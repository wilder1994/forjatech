<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\OrderRepository;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Order;
use App\Models\WeaponClass;
use App\Support\Money;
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

    public function matching(array $filters): Collection
    {
        return $this->filtered($filters)->get();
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

    public function numberTaken(int $year, int $number): bool
    {
        return Order::query()
            ->where('year', $year)
            ->where('number', $number)
            ->lockForUpdate()
            ->exists();
    }

    public function columnValues(array $filters, string $column): array
    {
        $scoped = $filters;
        unset($scoped['columns'][$column]);

        $pairs = [];
        foreach ($this->filtered($scoped)->get() as $order) {
            [$value, $label] = $this->columnPair($order, $column);
            if ($value === '') {
                continue;
            }
            $pairs[$value] = $label;
        }

        uasort($pairs, fn (string $left, string $right): int => strnatcasecmp($left, $right));

        $values = [];
        foreach ($pairs as $value => $label) {
            $values[] = ['value' => (string) $value, 'label' => $label];
        }

        return $values;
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

        $this->applyColumnFilters($query, $filters['columns'] ?? []);
        $this->applySort($query, (string) ($filters['sort'] ?? ''), (string) ($filters['sort_dir'] ?? ''));

        return $query;
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function applyColumnFilters(Builder $query, array $columns): void
    {
        foreach ($columns as $column => $values) {
            if (! is_array($values) || $values === []) {
                continue;
            }

            $values = array_values(array_map('strval', $values));

            match ($column) {
                'fecha' => $query->whereIn('ordered_at', $values),
                'orden' => $query->whereIn('number', array_map('intval', $values)),
                'cliente' => $query->whereHas('client', fn (Builder $client) => $client->whereIn('name', $values)),
                'documento' => $query->whereHas('client', fn (Builder $client) => $client->whereIn('document_number', $values)),
                'arma' => $query->whereHas('weapon', function (Builder $weapon) use ($values): void {
                    $weapon->where(function (Builder $inner) use ($values): void {
                        foreach ($values as $pair) {
                            [$classId, $brandId] = array_pad(explode('|', $pair, 2), 2, '');
                            $inner->orWhere(function (Builder $match) use ($classId, $brandId): void {
                                $match->where('weapon_class_id', $classId)
                                    ->where('brand_id', $brandId);
                            });
                        }
                    });
                }),
                'serie' => $query->whereHas('weapon', fn (Builder $weapon) => $weapon->whereIn('serial_number', $values)),
                'procedimiento' => $query->whereIn('procedures_label', $values),
                'valor' => $query->whereIn('subtotal', $values),
                'estado' => $query->whereIn('status', $values),
                default => null,
            };
        }
    }

    private function applySort(Builder $query, string $sort, string $direction): void
    {
        $direction = $direction === 'asc' ? 'asc' : 'desc';
        if ($sort === '') {
            return;
        }

        $query->reorder();

        match ($sort) {
            'fecha' => $query->orderBy('ordered_at', $direction)->orderBy('number', $direction),
            'orden' => $query->orderBy('number', $direction),
            'cliente' => $query->orderBy(
                Client::query()->select('name')->whereColumn('clients.id', 'orders.client_id'),
                $direction,
            ),
            'documento' => $query->orderBy(
                Client::query()->select('document_number')->whereColumn('clients.id', 'orders.client_id'),
                $direction,
            ),
            'arma' => $query
                ->orderBy(
                    WeaponClass::query()
                        ->select('weapon_classes.name')
                        ->join('weapons', 'weapons.weapon_class_id', '=', 'weapon_classes.id')
                        ->whereColumn('weapons.id', 'orders.weapon_id')
                        ->limit(1),
                    $direction,
                )
                ->orderBy(
                    Brand::query()
                        ->select('brands.name')
                        ->join('weapons', 'weapons.brand_id', '=', 'brands.id')
                        ->whereColumn('weapons.id', 'orders.weapon_id')
                        ->limit(1),
                    $direction,
                ),
            'serie' => $query->orderBy(
                \App\Models\Weapon::query()->select('serial_number')->whereColumn('weapons.id', 'orders.weapon_id'),
                $direction,
            ),
            'procedimiento' => $query->orderBy('procedures_label', $direction),
            'valor' => $query->orderBy('subtotal', $direction),
            'estado' => $query->orderBy('status', $direction),
            default => $query->orderByDesc('ordered_at')->orderByDesc('number'),
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function columnPair(Order $order, string $column): array
    {
        return match ($column) {
            'fecha' => [$order->ordered_at->toDateString(), $order->ordered_at->format('d/m/Y')],
            'orden' => [(string) $order->number, $order->code()],
            'cliente' => [(string) $order->client?->name, (string) $order->client?->name],
            'documento' => [(string) $order->client?->document_number, (string) $order->client?->document_number],
            'arma' => [
                ($order->weapon?->weapon_class_id ?? '').'|'.($order->weapon?->brand_id ?? ''),
                trim(($order->weapon?->weaponClass?->name ?? '').' '.($order->weapon?->brand?->name ?? '')),
            ],
            'serie' => [(string) $order->weapon?->serial_number, (string) $order->weapon?->serial_number],
            'procedimiento' => [(string) $order->procedures_label, (string) $order->procedures_label],
            'valor' => [(string) $order->subtotal, Money::format($order->subtotal)],
            'estado' => [$order->status->value, $order->status->label()],
            default => ['', ''],
        };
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
