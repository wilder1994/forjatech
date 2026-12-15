<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\OrderRepository;
use App\Models\Client;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentOrderRepository implements OrderRepository
{
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function indumil(array $filters, ?array $ids = null): Collection
    {
        $query = $this->filtered($filters)->where('status', '!=', 'anulado');

        if ($ids !== null && $ids !== []) {
            $query->whereIn('id', $ids);
        }

        return $query->get();
    }

    public function suggest(string $term, int $limit = 8): Collection
    {
        return $this->filtered(['q' => $term])->limit($limit)->get();
    }

    public function recent(int $limit = 8): Collection
    {
        return $this->base()->limit($limit)->get();
    }

    public function forClient(Client $client, array $filters, ?array $ids = null): Collection
    {
        $filters['client_id'] = $client->id;
        $query = $this->filtered($filters);

        if ($ids !== null && $ids !== []) {
            $query->whereIn('id', $ids);
        }

        return $query->get();
    }

    public function nextNumber(int $year): int
    {
        $max = Order::query()->where('year', $year)->lockForUpdate()->max('number');

        return ((int) $max) + 1;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filtered(array $filters): Builder
    {
        $query = $this->base();
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('number', 'like', '%'.$term.'%')
                    ->orWhere('procedures_label', 'like', '%'.$term.'%')
                    ->orWhereHas('client', function (Builder $client) use ($term): void {
                        $client->where('name', 'like', '%'.$term.'%')
                            ->orWhere('document_number', 'like', '%'.$term.'%');
                    })
                    ->orWhereHas('weapon', function (Builder $weapon) use ($term): void {
                        $weapon->where('serial_number', 'like', '%'.$term.'%')
                            ->orWhere('permit_number', 'like', '%'.$term.'%');
                    });
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['exclude_anulado'])) {
            $query->where('status', '!=', 'anulado');
        }

        if (! empty($filters['from'])) {
            $query->whereDate('ordered_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('ordered_at', '<=', $filters['to']);
        }

        if (! empty($filters['month'])) {
            $query->whereMonth('ordered_at', (int) $filters['month']);
        }

        if (! empty($filters['year'])) {
            $query->whereYear('ordered_at', (int) $filters['year']);
        }

        if (! empty($filters['client_id'])) {
            $query->where('client_id', $filters['client_id']);
        }

        if (! empty($filters['weapon_class_id'])) {
            $query->whereHas('weapon', fn (Builder $weapon) => $weapon->where('weapon_class_id', $filters['weapon_class_id']));
        }

        if (! empty($filters['brand_id'])) {
            $query->whereHas('weapon', fn (Builder $weapon) => $weapon->where('brand_id', $filters['brand_id']));
        }

        if (! empty($filters['caliber_id'])) {
            $query->whereHas('weapon', fn (Builder $weapon) => $weapon->where('caliber_id', $filters['caliber_id']));
        }

        if (! empty($filters['procedure_id'])) {
            $name = \App\Models\Procedure::query()->whereKey($filters['procedure_id'])->value('name');
            if ($name) {
                $query->where('procedures_label', 'like', '%'.$name.'%');
            }
        }

        if (! empty($filters['payment_method'])) {
            $query->whereHas('payments', fn (Builder $payment) => $payment->where('method', $filters['payment_method']));
        }

        return $query;
    }

    private function base(): Builder
    {
        return Order::query()
            ->with([
                'client',
                'weapon.weaponClass',
                'weapon.brand',
                'weapon.caliber',
                'items',
                'payments',
            ])
            ->orderByDesc('ordered_at')
            ->orderByDesc('number');
    }
}
