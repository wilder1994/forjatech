<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\OrderItem;
use Illuminate\Validation\ValidationException;

final class CatalogItemService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(CatalogCategory $category, array $data, ?CatalogItem $item = null): CatalogItem
    {
        $item ??= new CatalogItem();
        $item->fill([
            'category' => $category,
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?: null,
            'price' => $data['price'],
            'procedure_id' => $data['procedure_id'] ?: null,
            'estimated_days' => $data['estimated_days'] !== '' && $data['estimated_days'] !== null ? $data['estimated_days'] : null,
            'finish' => $data['finish'] ?: null,
            'coverage' => $data['coverage'] ?: null,
            'maintenance_kind' => $data['maintenance_kind'] ?: null,
            'component' => $data['component'] ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
        $item->save();

        $this->audit->record($item->wasRecentlyCreated ? 'catalog.created' : 'catalog.updated', $item, $category->label().': '.$item->name);

        return $item;
    }

    public function delete(CatalogItem $item): void
    {
        if (OrderItem::query()->where('catalog_item_id', $item->id)->exists()) {
            throw ValidationException::withMessages([
                'item' => 'El servicio ya está en órdenes. Desactívelo.',
            ]);
        }

        $this->audit->record('catalog.deleted', $item, 'Servicio eliminado '.$item->name);
        $item->delete();
    }
}
