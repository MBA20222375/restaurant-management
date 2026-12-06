@php
    $pricing = $prices->get($item->id) ?? ['price' => (float) $item->price, 'original' => (float) $item->price, 'discount' => 0, 'offer' => null];
    $offer = $pricing['offer'];
@endphp

<div class="card menu-card">
    <div class="card-body">
        <div class="menu-thumb mb-3">
            @if ($item->imageUrl())
                <img src="{{ $item->imageUrl() }}" alt="{{ $item->localizedName() }}">
            @else
                <span class="placeholder-initial">{{ mb_substr($item->localizedName(), 0, 1) }}</span>
            @endif
        </div>

        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <h3 class="card-title mb-1">{{ $item->localizedName() }}</h3>
                <div class="text-secondary small">{{ $item->subcategory?->category?->localizedName() }}</div>
            </div>
            @if ($offer)
                <span class="badge bg-red text-white">{{ __('app.menu.offers_badge') }}</span>
            @endif
        </div>

        @if ($item->description)
            <p class="text-secondary small mt-2 mb-2">{{ $item->description }}</p>
        @endif

        <div class="d-flex flex-wrap gap-1 mb-2">
            @foreach (($item->tags ?? []) as $tag)
                <span class="badge bg-secondary-lt">{{ __('app.tags.'.$tag) }}</span>
            @endforeach
        </div>

        <div class="d-flex align-items-baseline gap-2">
            @if ($offer)
                <span class="price-offer">{{ money($pricing['price']) }}</span>
                <span class="price-original">{{ money($pricing['original']) }}</span>
            @else
                <span class="fw-bold">{{ money($pricing['price']) }}</span>
            @endif
        </div>

        @if ($offer)
            <div class="small text-secondary mt-1">
                {{ $offer->name }} · {{ __('app.menu.valid_until') }} {{ $offer->end_date->format('d M Y') }}
            </div>
        @endif

        @if (! $item->isAvailable())
            <div class="mt-2"><x-status-badge status="out_of_stock" group="availability" /></div>
        @endif
    </div>
</div>
