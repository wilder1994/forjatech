<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Alert;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Support\Carbon;

final class AlertService
{
    public function refreshOrder(Order $order): void
    {
        $staleKey = 'order-stale:'.$order->id;
        $overdueKey = 'order-overdue:'.$order->id;

        $stale = $order->status === OrderStatus::Pendiente
            && $order->ordered_at !== null
            && $order->ordered_at->lt(now()->subDays(5)->startOfDay());

        $overdue = in_array($order->status, [OrderStatus::Pendiente, OrderStatus::EnProceso], true)
            && $order->promised_at !== null
            && $order->promised_at->lt(now()->startOfDay());

        $this->upsert(
            $staleKey,
            $stale,
            'orden',
            'Orden '.$order->code().' sigue pendiente',
            'Lleva más de 5 días sin pasar a proceso.',
            route('orders.edit', $order, false),
        );

        $this->upsert(
            $overdueKey,
            $overdue,
            'entrega',
            'Entrega vencida · orden '.$order->code(),
            'La fecha prometida ya pasó y la orden no está entregada.',
            route('orders.edit', $order, false),
        );
    }

    public function refreshAll(): void
    {
        Order::query()
            ->whereIn('status', [OrderStatus::Pendiente->value, OrderStatus::EnProceso->value])
            ->orderBy('id')
            ->each(fn (Order $order) => $this->refreshOrder($order));

        $tenant = tenant();
        if ($tenant instanceof Tenant && $tenant->license_ends_at instanceof Carbon) {
            $days = now()->startOfDay()->diffInDays($tenant->license_ends_at, false);
            $this->upsert(
                'license-expiring',
                $days >= 0 && $days <= 15,
                'licencia',
                'La licencia vence pronto',
                'Quedan '.$days.' días de vigencia.',
                route('settings', absolute: false),
            );
        }
    }

    private function upsert(string $key, bool $active, string $kind, string $title, string $body, string $href): void
    {
        if (! $active) {
            Alert::query()->where('dedupe_key', $key)->delete();

            return;
        }

        Alert::query()->updateOrCreate(
            ['dedupe_key' => $key],
            [
                'kind' => $kind,
                'title' => $title,
                'body' => $body,
                'href' => $href,
            ],
        );
    }
}
