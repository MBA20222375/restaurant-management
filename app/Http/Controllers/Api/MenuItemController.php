<?php

namespace App\Http\Controllers\Api;

use App\Models\MenuItem;
use App\Models\Subcategory;
use App\Services\OfferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuItemController extends ApiController
{
    public function __construct(private readonly OfferService $offers) {}

    public function index(Request $request): JsonResponse
    {
        $items = MenuItem::query()
            ->with('subcategory.category.section')
            ->when($request->filled('section_id'), fn ($q) => $q->whereHas('subcategory.category', fn ($c) => $c->where('section_id', $request->integer('section_id'))))
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas('subcategory', fn ($c) => $c->where('category_id', $request->integer('category_id'))))
            ->when($request->filled('subcategory_id'), fn ($q) => $q->where('subcategory_id', $request->integer('subcategory_id')))
            ->when($request->filled('availability'), fn ($q) => $q->where('availability', $request->string('availability')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->orderBy('name')
            ->paginate(20);

        $prices = $this->offers->priceMap(collect($items->items()));

        return $this->ok([
            'data' => collect($items->items())->map(fn (MenuItem $item) => $this->payload($item, $prices->get($item->id)))->all(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
            ],
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $term = (string) $request->string('q');

        $items = MenuItem::query()
            ->with('subcategory.category')
            ->where('name', 'like', '%'.$term.'%')
            ->orWhere('name_ar', 'like', '%'.$term.'%')
            ->limit(30)
            ->get();

        $prices = $this->offers->priceMap($items);

        return $this->ok($items->map(fn (MenuItem $item) => $this->payload($item, $prices->get($item->id))));
    }

    public function bySubcategory(Subcategory $subcategory): JsonResponse
    {
        $items = $subcategory->menuItems()->get();
        $prices = $this->offers->priceMap($items);

        return $this->ok($items->map(fn (MenuItem $item) => $this->payload($item, $prices->get($item->id))));
    }

    public function show(MenuItem $menuItem): JsonResponse
    {
        $menuItem->load('subcategory.category.section');

        return $this->ok($this->payload($menuItem, $this->offers->priceFor($menuItem)));
    }

    public function store(Request $request): JsonResponse
    {
        $item = MenuItem::create($this->validated($request));

        return $this->ok($this->payload($item, $this->offers->priceFor($item)), __('app.common.created_success'), 201);
    }

    public function update(Request $request, MenuItem $menuItem): JsonResponse
    {
        $menuItem->update($this->validated($request, false));

        return $this->ok($this->payload($menuItem->refresh(), $this->offers->priceFor($menuItem)), __('app.common.updated_success'));
    }

    public function destroy(MenuItem $menuItem): JsonResponse
    {
        $menuItem->delete();

        return $this->ok(null, __('app.common.deleted_success'));
    }

    public function availability(Request $request, MenuItem $menuItem): JsonResponse
    {
        $data = $request->validate([
            'availability' => ['required', Rule::in(['available', 'out_of_stock'])],
        ]);

        $menuItem->update($data);

        return $this->ok(['id' => $menuItem->id, 'availability' => $menuItem->availability], __('app.common.updated_success'));
    }

    /**
     * @param  array{price: float, original: float, discount: float, offer: \App\Models\Offer|null}|null  $pricing
     * @return array<string, mixed>
     */
    private function payload(MenuItem $item, ?array $pricing = null): array
    {
        $pricing ??= $this->offers->priceFor($item);

        return [
            'id' => $item->id,
            'subcategory_id' => $item->subcategory_id,
            'section' => $item->subcategory?->category?->section?->only(['id', 'name', 'name_ar']),
            'category' => $item->subcategory?->category?->only(['id', 'name', 'name_ar']),
            'subcategory' => $item->subcategory?->only(['id', 'name', 'name_ar']),
            'name' => $item->name,
            'name_ar' => $item->name_ar,
            'description' => $item->description,
            'price' => (float) $item->price,
            'final_price' => $pricing['price'],
            'offer' => $pricing['offer'] ? [
                'id' => $pricing['offer']->id,
                'name' => $pricing['offer']->name,
                'discount' => $pricing['discount'],
                'valid_until' => $pricing['offer']->end_date?->toDateString(),
            ] : null,
            'prep_time_minutes' => $item->prep_time_minutes,
            'availability' => $item->availability,
            'tags' => $item->tags ?? [],
            'image_url' => $item->imageUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating = true): array
    {
        return $request->validate([
            'subcategory_id' => ['required', 'exists:subcategories,id'],
            'name' => ['required', 'string', 'max:200'],
            'name_ar' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'prep_time_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'availability' => ['nullable', Rule::in(['available', 'out_of_stock'])],
            'tags' => ['nullable', 'array'],
            'tags.*' => [Rule::in(MenuItem::TAGS)],
        ]) + [
            'prep_time_minutes' => $request->integer('prep_time_minutes', 10),
            'availability' => $request->input('availability', 'available'),
            'tags' => $request->input('tags', []),
        ];
    }
}
