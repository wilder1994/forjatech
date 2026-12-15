<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    protected $fillable = [
        'legal_name',
        'trade_name',
        'nit',
        'tagline',
        'address',
        'city',
        'phone',
        'email',
        'logo_path',
        'header_path',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'legal_name' => (string) (tenant('name') ?: 'Armería'),
            'trade_name' => (string) (tenant('name') ?: 'Armería'),
            'tagline' => (string) (tenant('tagline') ?: 'Especializados en recubrimiento cerámico Cerakote'),
        ]);
    }
}
