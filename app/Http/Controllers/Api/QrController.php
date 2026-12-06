<?php

namespace App\Http\Controllers\Api;

use App\Models\RestaurantTable;
use App\Models\Section;
use App\Services\OfferService;

class QrController extends ApiController
{
    public function __construct(private readonly OfferService $offers) {}

    public function table(string $table_number, string $token)
    {
        $table = RestaurantTable::query()
            ->where('table_number', $table_number)
            ->where('qr_token', $token)
            ->first();

        if (! $table) {
            return $this->fail(__('app.public.invalid_qr'), [], 404);
        }

        return $this->ok([
            'table' => $table->only(['id', 'table_number', 'type', 'min_members', 'max_members', 'location', 'status']),
            'welcome' => __('app.public.welcome', ['number' => $table->table_number]),
            'menu' => $this->menuPayload(),
        ]);
    }

    public function menu()
    {
        return $this->ok($this->menuPayload());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function menuPayload(): array
    {
        $sections = Section::query()
            ->active()
            ->with(['categories' => fn ($q) => $q->where('is_active', true)->with([
                'subcategories' => fn ($s) => $s->where('is_active', true)->with('menuItems'),
            ])])
            ->orderBy('display_order')
            ->get();

        $items = $sections->flatMap(fn (Section $section) => $section->categories
            ->flatMap(fn ($category) => $category->subcategories->flatMap->menuItems));

        $prices = $this->offers->priceMap($items->values());

        return $sections->map(fn (Section $section) => [
            'id' => $section->id,
            'name' => $section->name,
            'name_ar' => $section->name_ar,
            'categories' => $section->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'name_ar' => $category->name_ar,
                'subcategories' => $category->subcategories->map(fn ($subcategory) => [
                    'id' => $subcategory->id,
                    'name' => $subcategory->name,
                    'name_ar' => $subcategory->name_ar,
                    'items' => $subcategory->menuItems->map(fn ($item) => [
                        'id' => $item->id,
                        'name' => $item->name,
                        'name_ar' => $item->name_ar,
                        'description' => $item->description,
                        'price' => (float) $item->price,
                        'final_price' => $prices->get($item->id)['price'] ?? (float) $item->price,
                        'offer_name' => $prices->get($item->id)['offer']?->name,
                        'availability' => $item->availability,
                        'tags' => $item->tags ?? [],
                    ])->all(),
                ])->all(),
            ])->all(),
        ])->all();
    }
}
