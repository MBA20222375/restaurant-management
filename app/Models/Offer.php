<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Offer extends Model
{
    public const DISCOUNT_TYPES = ['percentage', 'fixed'];

    protected $fillable = [
        'name', 'description', 'discount_type', 'discount_value',
        'start_date', 'end_date', 'start_time', 'end_time',
        'days', 'is_active', 'display_on_menu',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'days' => 'array',
            'is_active' => 'boolean',
            'display_on_menu' => 'boolean',
        ];
    }

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'offer_menu_item');
    }

    /**
     * Offers that are active for the given moment: inside their date range,
     * on one of their weekdays (or any day when none are chosen), inside
     * their time window (or all day when none is set) and switched on.
     */
    public function scopeActiveAt(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $at = $at ?: now();

        return $query->where('is_active', true)
            ->whereDate('start_date', '<=', $at->toDateString())
            ->whereDate('end_date', '>=', $at->toDateString());
    }

    public function appliesAt(?CarbonInterface $at = null): bool
    {
        $at = $at ?: now();

        if (! $this->is_active) {
            return false;
        }

        if ($at->lt($this->start_date->copy()->startOfDay()) || $at->gt($this->end_date->copy()->endOfDay())) {
            return false;
        }

        $days = $this->days ?? [];
        if (! empty($days) && ! in_array($at->isoWeekday(), array_map('intval', $days), true)) {
            return false;
        }

        if ($this->start_time && $this->end_time) {
            $now = $at->format('H:i:s');
            $start = $this->normalizeTime($this->start_time);
            $end = $this->normalizeTime($this->end_time);

            if ($start <= $end) {
                if ($now < $start || $now > $end) {
                    return false;
                }
            } elseif ($now < $start && $now > $end) {
                // Window crosses midnight (e.g. 22:00 - 02:00).
                return false;
            }
        }

        return true;
    }

    protected function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }

    /**
     * Discount amount for one unit priced at $price.
     */
    public function discountFor(float $price): float
    {
        $discount = $this->discount_type === 'percentage'
            ? $price * ((float) $this->discount_value / 100)
            : (float) $this->discount_value;

        return round(min($discount, $price), 2);
    }

    public function isExpired(): bool
    {
        return $this->end_date->copy()->endOfDay()->isPast();
    }

    public function statusKey(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        return $this->isExpired() ? 'expired' : 'active';
    }

    public function statusColor(): string
    {
        return match ($this->statusKey()) {
            'active' => 'green',
            'expired' => 'orange',
            default => 'secondary',
        };
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percentage'
            ? rtrim(rtrim(number_format((float) $this->discount_value, 2, '.', ''), '0'), '.').'%'
            : money($this->discount_value);
    }
}
