@extends('layouts.guest')

@section('title', __('app.public.menu_title'))

@section('content')
    <div class="hero-menu p-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="brand-mark">NV</span>
            <div>
                <h1 class="h1 mb-1">{{ setting('restaurant_name', __('app.app_name')) }}</h1>
                <div class="opacity-75">{{ __('app.public.menu_hint') }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($sections as $section)
            <div class="col-md-4">
                <a href="{{ route('public.menu.section', $section) }}" class="card card-link h-100 text-decoration-none">
                    <div class="card-body">
                        <h3 class="card-title">{{ $section->localizedName() }}</h3>
                        <div class="text-secondary small">{{ $section->description }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h2 mb-0">{{ __('app.public.menu_title') }}</h2>
        <span class="text-secondary small">{{ __('app.public.view_only') }}</span>
    </div>

    <div class="row g-3">
        @forelse ($items as $item)
            <div class="col-md-6 col-xl-4">
                @include('public.partials.item-card', ['item' => $item])
            </div>
        @empty
            <div class="col-12"><div class="empty-state">{{ __('app.menu.empty_menu') }}</div></div>
        @endforelse
    </div>

    <div class="text-center text-secondary small mt-4">
        {{ setting('restaurant_address') }} · {{ setting('restaurant_phone') }}
    </div>
@endsection
