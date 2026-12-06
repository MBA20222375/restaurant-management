<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Offer;
use Illuminate\Support\Collection;

class OfferService
{
    /**
     * The best offer that applies to an item right now, or null.
     */
    public function bestOfferFor(MenuItem $item): ?Offer
    {
        return $this->bestOfferFrom($item, $this->activeOffersForItems([$item->id])->get($item->id, collect()));
    }

    /**
     * Pricing information for one item: original price, discount and net price.
     *
     * @return array{price: float, original: float, discount: float, offer: Offer|null}
     */
    public function priceFor(MenuItem $item): array
    {
        return $this->priceFrom($item, $this->bestOfferFor($item));
    }

    /**
     * Active offers grouped by menu item id. One query for the whole menu.
     *
     * @param  array<int, int>  $itemIds
     * @return Collection<int, Collection<int, Offer>>
     */
    public function activeOffersForItems(array $itemIds): Collection
    {
        if (empty($itemIds)) {
            return collect();
        }

        $offers = Offer::query()
            ->activeAt()
            ->whereHas('menuItems', fn ($q) => $q->whereIn('menu_items.id', $itemIds))
            ->with(['menuItems' => fn ($q) => $q->whereIn('menu_items.id', $itemIds)])
            ->get();

        $grouped = collect();

        foreach ($offers as $offer) {
            if (! $offer->appliesAt()) {
                continue;
            }

            foreach ($offer->menuItems as $item) {
                $grouped->put($item->id, $grouped->get($item->id, collect())->push($offer));
            }
        }

        return $grouped;
    }

    /**
     * @param  Collection<int, Offer>  $offers
     */
    public function bestOfferFrom(MenuItem $item, Collection $offers): ?Offer
    {
        return $offers
            ->sortByDesc(fn (Offer $offer) => $offer->discountFor((float) $item->price))
            ->first();
    }

    /**
     * @return array{price: float, original: float, discount: float, offer: Offer|null}
     */
    public function priceFrom(MenuItem $item, ?Offer $offer): array
    {
        $original = (float) $item->price;
        $discount = $offer ? $offer->discountFor($original) : 0.0;

        return [
            'price' => round($original - $discount, 2),
            'original' => $original,
            'discount' => round($discount, 2),
            'offer' => $offer,
        ];
    }

    /**
     * Active offers for the menu display, keyed by item id.
     *
     * @param  Collection<int, MenuItem>  $items
     * @return Collection<int, array{price: float, original: float, discount: float, offer: Offer|null}>
     */
    public function priceMap(Collection $items): Collection
    {
        $offers = $this->activeOffersForItems($items->pluck('id')->all());

        return $items->mapWithKeys(fn (MenuItem $item) => [
            $item->id => $this->priceFrom($item, $this->bestOfferFrom($item, $offers->get($item->id, collect()))),
        ]);
    }
}
