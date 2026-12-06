<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class MenuItem extends Model
{
    public const TAGS = ['vegetarian', 'vegan', 'spicy', 'chef_special', 'popular'];

    protected $fillable = [
        'subcategory_id', 'name', 'name_ar', 'description', 'price',
        'image_path', 'prep_time_minutes', 'availability', 'tags',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'tags' => 'array',
            'prep_time_minutes' => 'integer',
        ];
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function category(): ?Category
    {
        return $this->subcategory?->category;
    }

    public function section(): ?Section
    {
        return $this->subcategory?->category?->section;
    }

    public function offers(): BelongsToMany
    {
        return $this->belongsToMany(Offer::class, 'offer_menu_item');
    }

    public function localizedName(): string
    {
        return app()->getLocale() === 'ar' && $this->name_ar ? $this->name_ar : $this->name;
    }

    public function imageUrl(): ?string
    {
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return Storage::disk('public')->url($this->image_path);
        }

        return null;
    }

    public function isAvailable(): bool
    {
        return $this->availability === 'available';
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('availability', 'available');
    }
}
