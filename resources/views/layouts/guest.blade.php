<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('app.auth.sign_in')) · {{ setting('restaurant_name', __('app.app_name')) }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}">
    @if (is_rtl())
        <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.rtl.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="d-flex flex-column bg-body-tertiary">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <a href="{{ route('public.menu') }}" class="navbar-brand navbar-brand-autodark d-inline-flex align-items-center gap-2 text-decoration-none">
                <span class="brand-mark brand-mark-lg">NV</span>
                <span class="h2 mb-0">{{ setting('restaurant_name', __('app.app_name')) }}</span>
            </a>
        </div>
        @include('partials.flash')
        @yield('content')
        <div class="text-center text-secondary mt-3">
            <a href="{{ route('locale.switch', 'en') }}" class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-ghost-secondary' }}">EN</a>
            <a href="{{ route('locale.switch', 'ar') }}" class="btn btn-sm {{ app()->getLocale() === 'ar' ? 'btn-primary' : 'btn-ghost-secondary' }}">ع</a>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/tabler/tabler.min.js') }}"></script>
</body>
</html>
