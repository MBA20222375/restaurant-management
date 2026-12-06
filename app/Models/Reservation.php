<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    public const STATUSES = ['confirmed', 'arrived', 'completed', 'cancelled', 'no_show'];
    public const OCCASIONS = ['none', 'birthday', 'anniversary', 'business', 'other'];
    public const DURATIONS = [60, 90, 120];

    protected $fillable = [
        'reservation_number', 'customer_name', 'customer_phone', 'guests',
        'type', 'reservation_date', 'reservation_time', 'duration_minutes',
        'table_id', 'special_occasion', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date',
            'guests' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function startsAt(): ?\Carbon\CarbonInterface
    {
        if (! $this->reservation_date || ! $this->reservation_time) {
            return null;
        }

        return \Carbon\Carbon::parse(
            $this->reservation_date->toDateString().' '.$this->reservation_time
        );
    }

    public function endsAt(): ?\Carbon\CarbonInterface
    {
        return $this->startsAt()?->copy()->addMinutes($this->duration_minutes);
    }

    public function isImmediate(): bool
    {
        return $this->type === 'immediate';
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'confirmed' => 'blue',
            'arrived' => 'green',
            'completed' => 'secondary',
            'cancelled' => 'red',
            'no_show' => 'orange',
            default => 'secondary',
        };
    }

    /**
     * Reservations that block a table for the same window.
     */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', ['confirmed', 'arrived']);
    }
}
