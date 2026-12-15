<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\CatalogItemRepository;
use App\Enums\CatalogCategory;
use App\Models\CatalogItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentCatalogItemRepository implements CatalogItemRepository
{
    public function paginate(CatalogCategory $category, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $term = trim((string) ($filters['q'] ?? ''));

        return CatalogItem::query()
            ->with('procedure')
            ->where('category', $category)
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhere('finish', 'like', '%'.$term.'%')
                        ->orWhere('component', 'like', '%'.$term.'%');
                });
            })
            ->when(($filters['active'] ?? '') !== '', fn (Builder $query) => $query->where('is_active', $filters['active'] === '1'))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function active(): Collection
    {
        return CatalogItem::query()
            ->with('procedure')
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }
}
