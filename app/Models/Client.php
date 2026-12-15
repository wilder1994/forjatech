<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClientDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'document_type',
        'document_number',
        'name',
        'phone',
        'email',
        'address',
        'city',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => ClientDocumentType::class,
            'is_active' => 'boolean',
        ];
    }

    public function weapons(): HasMany
    {
        return $this->hasMany(Weapon::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function documentLabel(): string
    {
        $type = $this->document_type?->label() ?? 'Documento';

        return $type.' '.$this->document_number;
    }
}
