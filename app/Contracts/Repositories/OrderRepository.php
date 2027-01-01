<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Client;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface OrderRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Order>
     */
    public function matching(array $filters): Collection;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Order>
     */
    public function indumil(array $filters, ?array $ids = null): Collection;

    /**
     * @return Collection<int, Order>
     */
    public function suggest(string $term, int $limit = 8): Collection;

    /**
     * @return Collection<int, Order>
     */
    public function recent(int $limit = 8): Collection;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Order>
     */
    public function forClient(Client $client, array $filters, ?array $ids = null): Collection;

    public function nextNumber(int $year): int;

    public function numberTaken(int $year, int $number): bool;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{value: string, label: string}>
     */
    public function columnValues(array $filters, string $column): array;
}
