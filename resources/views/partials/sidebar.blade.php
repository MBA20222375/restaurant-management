@php
    use App\Models\User;

    $user = auth()->user();
    $items = [];

    if ($user->isAdmin()) {
        $items = [
            ['header' => __('app.nav.dashboard')],
            ['label' => __('app.nav.dashboard'), 'url' => route('admin.dashboard'), 'icon' => 'dashboard', 'active' => 'admin.dashboard'],
            ['header' => __('app.nav.operations')],
            ['label' => __('app.nav.orders'), 'url' => route('admin.orders.index'), 'icon' => 'receipt', 'active' => 'admin.orders.*'],
            ['label' => __('app.nav.reservations'), 'url' => route('admin.reservations.index'), 'icon' => 'calendar', 'active' => 'admin.reservations.*'],
            ['label' => __('app.nav.kitchen'), 'url' => route('kitchen.index'), 'icon' => 'chef', 'active' => 'kitchen.*'],
            ['label' => __('app.nav.bills'), 'url' => route('admin.bills.index'), 'icon' => 'cash', 'active' => 'admin.bills.*'],
            ['header' => __('app.nav.menu_management')],
            ['label' => __('app.nav.sections'), 'url' => route('admin.sections.index'), 'icon' => 'layers', 'active' => 'admin.sections.*'],
            ['label' => __('app.nav.categories'), 'url' => route('admin.categories.index'), 'icon' => 'folder', 'active' => 'admin.categories.*'],
            ['label' => __('app.nav.subcategories'), 'url' => route('admin.subcategories.index'), 'icon' => 'list', 'active' => 'admin.subcategories.*'],
            ['label' => __('app.nav.items'), 'url' => route('admin.items.index'), 'icon' => 'coffee', 'active' => 'admin.items.*'],
            ['label' => __('app.nav.tables'), 'url' => route('admin.tables.index'), 'icon' => 'table', 'active' => 'admin.tables.*'],
            ['label' => __('app.nav.offers'), 'url' => route('admin.offers.index'), 'icon' => 'tag', 'active' => 'admin.offers.*'],
            ['header' => __('app.nav.administration')],
            ['label' => __('app.nav.reports'), 'url' => route('admin.reports.index'), 'icon' => 'chart', 'active' => 'admin.reports.*'],
            ['label' => __('app.nav.users'), 'url' => route('admin.users.index'), 'icon' => 'users', 'active' => 'admin.users.*'],
            ['label' => __('app.nav.settings'), 'url' => route('admin.settings.edit'), 'icon' => 'settings', 'active' => 'admin.settings.*'],
        ];
    } elseif ($user->isWaiter()) {
        $items = [
            ['header' => __('app.nav.operations')],
            ['label' => __('app.nav.dashboard'), 'url' => route('waiter.dashboard'), 'icon' => 'dashboard', 'active' => 'waiter.dashboard'],
            ['label' => __('app.nav.new_order'), 'url' => route('waiter.orders.create'), 'icon' => 'plus-circle', 'active' => 'waiter.orders.create'],
            ['label' => __('app.nav.orders'), 'url' => route('waiter.orders.index'), 'icon' => 'receipt', 'active' => 'waiter.orders.*'],
            ['label' => __('app.nav.tables'), 'url' => route('waiter.tables.index'), 'icon' => 'table', 'active' => 'waiter.tables.*'],
            ['label' => __('app.nav.reservations'), 'url' => route('waiter.reservations.index'), 'icon' => 'calendar', 'active' => 'waiter.reservations.*'],
            ['header' => __('app.nav.menu_management')],
            ['label' => __('app.nav.public_menu'), 'url' => route('public.menu'), 'icon' => 'coffee', 'active' => 'public.menu*'],
        ];
    } elseif ($user->isCashier()) {
        $items = [
            ['header' => __('app.nav.billing')],
            ['label' => __('app.nav.dashboard'), 'url' => route('cashier.dashboard'), 'icon' => 'dashboard', 'active' => 'cashier.dashboard'],
            ['label' => __('app.nav.bills'), 'url' => route('cashier.bills.index'), 'icon' => 'receipt', 'active' => 'cashier.bills.*'],
            ['header' => __('app.nav.menu_management')],
            ['label' => __('app.nav.public_menu'), 'url' => route('public.menu'), 'icon' => 'coffee', 'active' => 'public.menu*'],
        ];
    } else {
        $items = [
            ['header' => __('app.nav.operations')],
            ['label' => __('app.nav.kitchen'), 'url' => route('kitchen.index'), 'icon' => 'chef', 'active' => 'kitchen.index'],
            ['label' => __('app.nav.history'), 'url' => route('kitchen.history'), 'icon' => 'clock', 'active' => 'kitchen.history'],
        ];
    }
@endphp

<aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <h1 class="navbar-brand navbar-brand-autodark">
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                <span class="brand-mark">NV</span>
                <span class="brand-text">{{ setting('restaurant_name', 'Restaurant') }}</span>
            </a>
        </h1>
        <div class="collapse navbar-collapse" id="sidebar-menu">
            <ul class="navbar-nav pt-lg-3">
                @foreach ($items as $item)
                    @if (isset($item['header']))
                        <li class="nav-item mt-2">
                            <span class="nav-link text-uppercase text-white-50 small">{{ $item['header'] }}</span>
                        </li>
                    @else
                        <li class="nav-item {{ request()->routeIs($item['active']) ? 'active' : '' }}">
                            <a class="nav-link" href="{{ $item['url'] }}">
                                <span class="nav-link-icon"><x-icon :name="$item['icon']" /></span>
                                <span class="nav-link-title">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>
    </div>
</aside>
