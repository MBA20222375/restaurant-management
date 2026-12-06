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
