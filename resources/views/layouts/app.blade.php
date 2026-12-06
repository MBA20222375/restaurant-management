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
        <header class="navbar navbar-expand-md d-print-none">
            <div class="container-xl">
                <div class="navbar-nav flex-row order-md-last">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
                            <span class="avatar avatar-sm avatar-rounded" style="background-image: url('{{ auth()->user()->avatarUrl() }}')"></span>
                            <div class="d-none d-xl-block ps-2">
                                <div>{{ auth()->user()->name }}</div>
                                <div class="mt-1 small text-secondary">{{ auth()->user()->roleLabel() }}</div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                            <a href="{{ route('profile.edit') }}" class="dropdown-item">
                                <x-icon name="user" class="me-2" />{{ __('app.nav.profile') }}
                            </a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <x-icon name="logout" class="me-2" />{{ __('app.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('app.language') }}">
                        <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">EN</a>
                        <a href="{{ route('locale.switch', 'ar') }}" class="btn {{ app()->getLocale() === 'ar' ? 'btn-primary' : 'btn-outline-secondary' }}">ع</a>
                    </div>
                    <a href="{{ route('public.menu') }}" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex">
                        <x-icon name="coffee" class="me-1" />{{ __('app.nav.public_menu') }}
                    </a>
                </div>
            </div>
        </header>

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
