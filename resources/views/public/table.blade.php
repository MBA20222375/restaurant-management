@extends('layouts.guest')

@section('title', __('app.public.table_title', ['number' => $table->table_number]))

@section('content')
    <div class="hero-menu p-4 mb-3">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div>
                <div class="text-uppercase small opacity-75">{{ setting('restaurant_name') }}</div>
                <h1 class="h1 mb-1">{{ __('app.public.welcome', ['number' => $table->table_number]) }}</h1>
                <div class="opacity-75">
                    {{ __('app.public.table_type', ['type' => __('app.type.'.$table->type), 'min' => $table->min_members, 'max' => $table->max_members]) }}
                </div>
            </div>
            <div class="text-end">
                <div class="brand-mark">NV</div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div>
                <div class="fw-bold">{{ __('app.public.call_hint') }}</div>
                <div class="text-secondary small">{{ __('app.public.open_now') }}</div>
            </div>
            <form method="POST" action="{{ route('public.table.call', ['tableNumber' => $table->table_number, 'token' => $table->qr_token]) }}">
                @csrf
                <input type="hidden" name="note" value="{{ __('app.actions.call_waiter') }}">
                <button type="submit" class="btn btn-primary">
                    <x-icon name="bell" class="me-1" />{{ __('app.actions.call_waiter') }}
                </button>
            </form>
        </div>
    </div>

    <p class="text-secondary small">{{ __('app.public.view_only') }}</p>

    @foreach ($sections as $section)
        <div class="mt-4">
            <h2 class="h2">{{ $section->localizedName() }}</h2>
            @foreach ($section->categories as $category)
                @foreach ($category->subcategories as $subcategory)
                    <div class="mt-3">
                        <div class="text-uppercase text-secondary small fw-bold mb-2">
                            {{ $category->localizedName() }} · {{ $subcategory->localizedName() }}
                        </div>
                        <div class="row g-3">
                            @foreach ($subcategory->menuItems as $item)
                                <div class="col-md-6 col-xl-4">
                                    @include('public.partials.item-card', ['item' => $item])
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endforeach
        </div>
    @endforeach

    <div class="card mt-4">
        <div class="card-body">
            <div class="fw-bold mb-1">{{ __('app.public.contact') }}</div>
            <div class="text-secondary">{{ setting('restaurant_address') }}</div>
            <div class="text-secondary">{{ setting('restaurant_phone') }} · {{ setting('restaurant_email') }}</div>
        </div>
    </div>
@endsection
