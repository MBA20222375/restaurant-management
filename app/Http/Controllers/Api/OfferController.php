<?php

namespace App\Http\Controllers\Api;

use App\Models\MenuItem;
use App\Models\Offer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfferController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->ok(Offer::withCount('menuItems')->latest()->get()->map(fn (Offer $offer) => $this->payload($offer)));
    }

    public function active(): JsonResponse
    {
        $offers = Offer::query()->activeAt()->withCount('menuItems')->get()
            ->filter(fn (Offer $offer) => $offer->appliesAt());

        return $this->ok($offers->values()->map(fn (Offer $offer) => $this->payload($offer)));
    }

    public function forItem(MenuItem $menuItem): JsonResponse
    {
        $offers = Offer::query()
            ->activeAt()
            ->whereHas('menuItems', fn ($q) => $q->where('menu_items.id', $menuItem->id))
            ->get()
            ->filter(fn (Offer $offer) => $offer->appliesAt());

        return $this->ok([
            'item' => $menuItem->only(['id', 'name', 'price']),
            'offers' => $offers->values()->map(fn (Offer $offer) => $this->payload($offer) + [
                'discounted_price' => round((float) $menuItem->price - $offer->discountFor((float) $menuItem->price), 2),
            ]),
        ]);
    }

    public function show(Offer $offer): JsonResponse
    {
        return $this->ok($this->payload($offer->loadCount('menuItems')) + [
            'items' => $offer->menuItems->map->only(['id', 'name', 'price']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $items = $data['items'];
        unset($data['items']);

        $offer = Offer::create($data);
        $offer->menuItems()->sync($items);

        return $this->ok($this->payload($offer->loadCount('menuItems')), __('app.common.created_success'), 201);
    }

    public function update(Request $request, Offer $offer): JsonResponse
    {
        $data = $this->validated($request);
        $items = $data['items'];
        unset($data['items']);

        $offer->update($data);
        $offer->menuItems()->sync($items);

        return $this->ok($this->payload($offer->loadCount('menuItems')), __('app.common.updated_success'));
    }

    public function destroy(Offer $offer): JsonResponse
    {
        $offer->delete();

        return $this->ok(null, __('app.common.deleted_success'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Offer $offer): array
    {
        return [
            'id' => $offer->id,
            'name' => $offer->name,
            'description' => $offer->description,
            'discount_type' => $offer->discount_type,
            'discount_value' => (float) $offer->discount_value,
            'start_date' => $offer->start_date?->toDateString(),
            'end_date' => $offer->end_date?->toDateString(),
            'start_time' => $offer->start_time,
            'end_time' => $offer->end_time,
            'days' => $offer->days ?? [],
            'is_active' => $offer->is_active,
            'status' => $offer->statusKey(),
            'items_count' => $offer->menu_items_count ?? $offer->menuItems()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['required', Rule::in(Offer::DISCOUNT_TYPES)],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'between:1,7'],
            'is_active' => ['nullable', 'boolean'],
            'display_on_menu' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'exists:menu_items,id'],
        ]) + [
            'days' => $request->input('days', []),
            'is_active' => $request->boolean('is_active', true),
            'display_on_menu' => $request->boolean('display_on_menu', true),
        ];
    }
}
