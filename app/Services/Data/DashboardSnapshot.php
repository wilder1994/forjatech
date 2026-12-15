<?php

declare(strict_types=1);

namespace App\Services\Data;

use Illuminate\Support\Collection;

final class DashboardSnapshot
{
    /**
     * @param  array<int, int>  $receivedByMonth
     * @param  array<int, int>  $deliveredByMonth
     * @param  array<int, float>  $revenueByMonth
     * @param  list<array{label: string, total: int, color: string}>  $procedures
     * @param  list<array{label: string, total: int}>  $brands
     */
    public function __construct(
        public readonly int $ordersTotal,
        public readonly int $delivered,
        public readonly int $inProgress,
        public readonly int $pending,
        public readonly int $clients,
        public readonly array $receivedByMonth,
        public readonly array $deliveredByMonth,
        public readonly array $revenueByMonth,
        public readonly array $procedures,
        public readonly array $brands,
        public readonly Collection $recent,
        public readonly int $year,
    ) {}
}
