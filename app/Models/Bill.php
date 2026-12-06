<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bill extends Model
{
    public const PAYMENT_METHODS = ['cash', 'card', 'upi', 'other'];
    public const STATUSES = ['open', 'paid', 'void'];
    public const PAYMENT_STATUSES = ['pending', 'paid', 'partially_paid'];

    protected $fillable = [
        'bill_number', 'order_id', 'cashier_id', 'subtotal', 'discount_total',
        'tax_total', 'service_total', 'grand_total', 'payment_method',
        'amount_received', 'change_amount', 'payment_status', 'status',
        'generated_at', 'paid_at', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'service_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'paid' => 'green',
            'void' => 'red',
            default => 'orange',
        };
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', 'paid');
    }

    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('paid_at', [$from.' 00:00:00', $to.' 23:59:59']);
    }
}
