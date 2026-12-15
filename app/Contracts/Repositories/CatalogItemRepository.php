<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Enums\CatalogCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CatalogItemRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(CatalogCategory $category, array $filters, int $perPage = 12): LengthAwarePaginator;

    public function active(): Collection;
}
