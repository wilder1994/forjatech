<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDocument extends Model
{
    protected $fillable = [
        'order_id',
        'kind',
        'path',
        'original_name',
        'size',
    ];

    protected function casts(): array
    {
        return [
            'kind' => DocumentKind::class,
            'size' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
