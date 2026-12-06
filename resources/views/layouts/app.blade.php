<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', __('app.nav.dashboard')) · {{ setting('restaurant_name', __('app.app_name')) }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}">
    @if (is_rtl())
        <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.rtl.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="layout-fluid">
<div class="page">
    @include('partials.sidebar')

    <div class="page-wrapper">
        @include('partials.topbar')

        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">@yield('pretitle', setting('restaurant_name', __('app.app_name')))</div>
                        <h2 class="page-title">@yield('title', __('app.nav.dashboard'))</h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none">
                        @yield('actions')
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>

        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl">
                <div class="row text-center align-items-center">
                    <div class="col-12 text-secondary">
                        {{ setting('restaurant_name', __('app.app_name')) }} · {{ __('app.app_name') }}
                    </div>
                </div>
            </div>
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/tabler/tabler.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
@stack('scripts')
</body>
</html>
