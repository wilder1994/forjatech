<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\OrderRepository;
use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Data\DashboardSnapshot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DashboardService
{
    /** @var list<string> */
    private const COLORS = [
        '#d4b06a', '#6e8b74', '#a33b32', '#5d6d82', '#e7d7b1', '#8d6b34',
        '#c08457', '#3f6f8c', '#b08968', '#7c8c6a', '#d4766a', '#4f6d62',
    ];

    public function __construct(private readonly OrderRepository $orders) {}

    public function snapshot(int $year): DashboardSnapshot
    {
        $base = Order::query()->whereYear('ordered_at', $year)->where('status', '!=', OrderStatus::Anulado->value);

        $received = $this->monthInts(
            (clone $base)->selectRaw('MONTH(ordered_at) as month, COUNT(*) as total')->groupBy('month')->pluck('total', 'month')
        );

        $deliveredMonths = $this->monthInts(
            Order::query()
                ->where('status', OrderStatus::Entregado->value)
                ->whereRaw('YEAR(COALESCE(delivered_at, ordered_at)) = ?', [$year])
                ->selectRaw('MONTH(COALESCE(delivered_at, ordered_at)) as month, COUNT(*) as total')
                ->groupBy('month')
                ->pluck('total', 'month')
        );

        $revenue = $this->monthFloats(
            (clone $base)
                ->selectRaw('MONTH(ordered_at) as month, COALESCE(SUM(subtotal), 0) as total')
                ->groupBy('month')
                ->pluck('total', 'month')
        );

        $procedures = OrderItem::query()
            ->select('procedure_name', DB::raw('COUNT(*) as total'))
            ->whereNotNull('procedure_name')
            ->where('procedure_name', '!=', '')
            ->whereHas('order', fn ($query) => $query->whereYear('ordered_at', $year)->where('status', '!=', OrderStatus::Anulado->value))
            ->groupBy('procedure_name')
            ->orderByDesc('total')
            ->get()
            ->values()
            ->map(fn ($row, int $index) => [
                'label' => (string) $row->procedure_name,
                'total' => (int) $row->total,
                'color' => self::COLORS[$index % count(self::COLORS)],
            ])
            ->all();

        $brands = Order::query()
            ->join('weapons', 'weapons.id', '=', 'orders.weapon_id')
            ->join('brands', 'brands.id', '=', 'weapons.brand_id')
            ->whereYear('orders.ordered_at', $year)
            ->where('orders.status', '!=', OrderStatus::Anulado->value)
            ->select('brands.name as label', DB::raw('COUNT(*) as total'))
            ->groupBy('brands.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['label' => (string) $row->label, 'total' => (int) $row->total])
            ->all();

        return new DashboardSnapshot(
            ordersTotal: (int) (clone $base)->count(),
            delivered: (int) (clone $base)->where('status', OrderStatus::Entregado->value)->count(),
            inProgress: (int) (clone $base)->where('status', OrderStatus::EnProceso->value)->count(),
            pending: (int) (clone $base)->where('status', OrderStatus::Pendiente->value)->count(),
            clients: (int) Client::query()->where('is_active', true)->count(),
            receivedByMonth: $received,
            deliveredByMonth: $deliveredMonths,
            revenueByMonth: $revenue,
            procedures: $procedures,
            brands: $brands,
            recent: $this->orders->recent(8),
            year: $year,
        );
    }

    /**
     * @param  Collection<int|string, mixed>  $counts
     * @return array<int, int>
     */
    private function monthInts(Collection $counts): array
    {
        $months = array_fill(1, 12, 0);
        foreach ($counts as $month => $total) {
            $months[(int) $month] = (int) $total;
        }

        return $months;
    }

    /**
     * @param  Collection<int|string, mixed>  $counts
     * @return array<int, float>
     */
    private function monthFloats(Collection $counts): array
    {
        $months = array_fill(1, 12, 0.0);
        foreach ($counts as $month => $total) {
            $months[(int) $month] = round((float) $total, 2);
        }

        return $months;
    }
}
