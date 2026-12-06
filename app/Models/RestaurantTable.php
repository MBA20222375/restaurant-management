<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RestaurantTable extends Model
{
    protected $table = 'tables';

    public const STATUSES = ['available', 'occupied', 'reserved', 'maintenance'];
    public const TYPES = ['private', 'public'];

    protected $fillable = [
        'table_number', 'type', 'min_members', 'max_members',
        'location', 'status', 'notes', 'qr_token',
    ];

    protected function casts(): array
    {
        return ['min_members' => 'integer', 'max_members' => 'integer'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'table_id');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(WaiterCall::class, 'table_id');
    }

    public function ensureQrToken(): string
    {
        if (! $this->qr_token) {
            $this->forceFill(['qr_token' => Str::random(32)])->save();
        }

        return $this->qr_token;
    }

    public function qrUrl(): string
    {
        return route('public.table', [
            'tableNumber' => $this->table_number,
            'token' => $this->qr_token,
        ]);
    }

    public function fits(int $guests): bool
    {
        return $guests >= $this->min_members && $guests <= $this->max_members;
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'available' => 'green',
            'occupied' => 'red',
            'reserved' => 'orange',
            'maintenance' => 'secondary',
            default => 'secondary',
        };
    }
}
