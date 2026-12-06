@extends('layouts.guest')

@section('title', $section->localizedName())

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        @foreach ($sections as $menuSection)
            <a href="{{ route('public.menu.section', $menuSection) }}"
               class="btn btn-sm section-pill {{ $menuSection->id === $section->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $menuSection->localizedName() }}
            </a>
        @endforeach
        <a href="{{ route('public.menu') }}" class="btn btn-sm btn-ghost-secondary">{{ __('app.common.all') }}</a>
    </div>

    <h1 class="h1 mb-1">{{ $section->localizedName() }}</h1>
    <p class="text-secondary">{{ $section->description }}</p>

    @foreach ($section->categories as $category)
        <div class="mt-4">
            <h2 class="h2 mb-1">{{ $category->localizedName() }}</h2>
            @foreach ($category->subcategories as $subcategory)
                <div class="mt-3">
                    <div class="text-uppercase text-secondary small fw-bold mb-2">{{ $subcategory->localizedName() }}</div>
                    <div class="row g-3">
                        @foreach ($subcategory->menuItems as $item)
                            <div class="col-md-6 col-xl-4">
                                @include('public.partials.item-card', ['item' => $item])
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
@endsection
