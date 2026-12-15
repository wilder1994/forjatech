<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Weapon extends Model
{
    protected $fillable = [
        'client_id',
        'weapon_class_id',
        'brand_id',
        'caliber_id',
        'permit_number',
        'serial_number',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function weaponClass(): BelongsTo
    {
        return $this->belongsTo(WeaponClass::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function caliber(): BelongsTo
    {
        return $this->belongsTo(Caliber::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function summary(): string
    {
        $parts = array_filter([
            $this->weaponClass?->name,
            $this->brand?->name,
            $this->caliber?->name,
            $this->serial_number,
        ]);

        return implode(' · ', $parts);
    }
}
