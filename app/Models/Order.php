<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUSES = ['draft', 'pending', 'preparing', 'ready', 'served', 'completed', 'cancelled'];

    /** Statuses the kitchen still works on. */
    public const KITCHEN_STATUSES = ['pending', 'preparing'];

    /** Statuses a bill can be raised from. */
    public const BILLABLE_STATUSES = ['ready', 'served'];

    protected $fillable = [
        'order_number', 'reservation_id', 'table_id', 'customer_name', 'customer_phone',
        'guests', 'waiter_id', 'status', 'subtotal', 'discount_total', 'tax_total',
        'service_total', 'grand_total', 'notes', 'placed_at', 'preparing_at',
        'ready_at', 'served_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'placed_at' => 'datetime',
            'preparing_at' => 'datetime',
            'ready_at' => 'datetime',
            'served_at' => 'datetime',
            'completed_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'service_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'guests' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function bill(): HasOne
    {
        return $this->hasOne(Bill::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'pending'], true);
    }

    public function isKitchenActive(): bool
    {
        return in_array($this->status, self::KITCHEN_STATUSES, true);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'draft' => 'secondary',
            'pending' => 'red',
            'preparing' => 'orange',
            'ready' => 'green',
            'served' => 'blue',
            'completed' => 'dark',
            'cancelled' => 'secondary',
            default => 'secondary',
        };
    }

    public function elapsedMinutes(): int
    {
        return (int) ($this->placed_at ?? $this->created_at)->diffInMinutes(now());
    }

    /**
     * Colour band used by the kitchen display.
     */
    public function urgency(): string
    {
        $minutes = $this->status === 'preparing' && $this->preparing_at
            ? (int) $this->preparing_at->diffInMinutes(now())
            : $this->elapsedMinutes();

        if ($minutes > 25) {
            return 'delayed';
        }

        return $minutes >= 15 ? 'aging' : 'normal';
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', now()->toDateString());
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->whereHas('bill', fn (Builder $q) => $q->where('status', 'paid'));
    }
}
