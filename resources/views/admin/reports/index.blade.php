@extends('layouts.app')

@section('title', __('app.reports.title'))
@section('pretitle', __('app.nav.reports'))

@section('content')
    <div class="row row-cards">
        @php
            $cards = [
                ['route' => 'admin.reports.daily', 'icon' => 'calendar', 'title' => 'reports.daily', 'desc' => 'reports.daily_desc'],
                ['route' => 'admin.reports.monthly', 'icon' => 'chart', 'title' => 'reports.monthly', 'desc' => 'reports.monthly_desc'],
                ['route' => 'admin.reports.custom', 'icon' => 'calendar', 'title' => 'reports.custom', 'desc' => 'reports.custom_desc'],
                ['route' => 'admin.reports.popular', 'icon' => 'star', 'title' => 'reports.popular', 'desc' => 'reports.popular_desc'],
                ['route' => 'admin.reports.offers', 'icon' => 'tag', 'title' => 'reports.offers', 'desc' => 'reports.offers_desc'],
                ['route' => 'admin.reports.tables', 'icon' => 'table', 'title' => 'reports.tables', 'desc' => 'reports.tables_desc'],
            ];
        @endphp

        @foreach ($cards as $card)
            <div class="col-md-6 col-xl-4">
                <a href="{{ route($card['route']) }}" class="card card-link">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <span class="avatar bg-primary-lt me-2"><x-icon :name="$card['icon']" size="20" /></span>
                            <div class="h3 mb-0">{{ __($card['title']) }}</div>
                        </div>
                        <div class="text-secondary">{{ __($card['desc']) }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
