<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\ClientRepository;
use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentClientRepository implements ClientRepository
{
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $term = trim((string) ($filters['q'] ?? ''));

        return Client::query()
            ->withCount(['orders', 'weapons'])
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhere('document_number', 'like', '%'.$term.'%')
                        ->orWhere('phone', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%');
                });
            })
            ->when(($filters['active'] ?? '') !== '', fn (Builder $query) => $query->where('is_active', $filters['active'] === '1'))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function search(string $term, int $limit = 8): Collection
    {
        $term = trim($term);
        if ($term === '') {
            return collect();
        }

        return Client::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($term): void {
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('document_number', 'like', '%'.$term.'%')
                    ->orWhereHas('weapons', function (Builder $weapons) use ($term): void {
                        $weapons->where('serial_number', 'like', '%'.$term.'%')
                            ->orWhere('permit_number', 'like', '%'.$term.'%')
                            ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', '%'.$term.'%'))
                            ->orWhereHas('weaponClass', fn (Builder $class) => $class->where('name', 'like', '%'.$term.'%'));
                    });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }
}
