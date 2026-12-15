<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number',
        'year',
        'client_id',
        'weapon_id',
        'ordered_at',
        'promised_at',
        'delivered_at',
        'status',
        'notes',
        'procedures_label',
        'subtotal',
        'legacy_order_path',
        'legacy_permit_path',
        'created_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'ordered_at' => 'date',
            'promised_at' => 'date',
            'delivered_at' => 'date',
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'number' => 'integer',
            'year' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(OrderDocument::class);
    }

    public function code(): string
    {
        return str_pad((string) $this->number, 6, '0', STR_PAD_LEFT);
    }

    public function paidAmount(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('amount');
        }

        return (float) $this->payments()->sum('amount');
    }

    public function balance(): float
    {
        return round((float) $this->subtotal - $this->paidAmount(), 2);
    }
}
