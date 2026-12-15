<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CatalogCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogItem extends Model
{
    protected $fillable = [
        'category',
        'name',
        'description',
        'price',
        'procedure_id',
        'estimated_days',
        'finish',
        'coverage',
        'maintenance_kind',
        'component',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => CatalogCategory::class,
            'price' => 'decimal:2',
            'estimated_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function detail(): string
    {
        return match ($this->category) {
            CatalogCategory::Personalizacion => trim(implode(' · ', array_filter([$this->finish, $this->coverage]))),
            CatalogCategory::Mantenimiento => (string) $this->maintenance_kind,
            CatalogCategory::Reparacion => (string) $this->component,
            default => '',
        };
    }
}
