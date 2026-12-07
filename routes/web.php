<?php

use App\Http\Controllers\Admin\BillController as AdminBillController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubcategoryController;
use App\Http\Controllers\Admin\TableController as AdminTableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Cashier\BillController;
use App\Http\Controllers\Cashier\DashboardController as CashierDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Kitchen\KitchenController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\MenuController as PublicMenuController;
use App\Http\Controllers\Public\TableController as PublicTableController;
use App\Http\Controllers\Waiter\DashboardController as WaiterDashboardController;
use App\Http\Controllers\Waiter\OrderController;
use App\Http\Controllers\Waiter\ReservationController;
use App\Http\Controllers\Waiter\TableController as WaiterTableController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('home'));

// ---------------------------------------------------------------- guests
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth', 'active'])->name('logout');

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

// ------------------------------------------------------- public / QR menu
Route::get('/menu', [PublicMenuController::class, 'index'])->name('public.menu');
Route::get('/menu/section/{section}', [PublicMenuController::class, 'section'])->name('public.menu.section');
Route::get('/table/{tableNumber}/{token}', [PublicTableController::class, 'show'])->name('public.table');
Route::post('/table/{tableNumber}/{token}/call', [PublicTableController::class, 'callWaiter'])
    ->middleware('throttle:10,1')->name('public.table.call');

// ------------------------------------------------------------- signed in
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
});

// ----------------------------------------------------------------- admin
Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('users', UserController::class)->except(['show']);
    Route::resource('sections', SectionController::class)->except(['show']);
    Route::post('sections/{section}/move', [SectionController::class, 'move'])->name('sections.move');

    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::post('categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');

    Route::resource('subcategories', SubcategoryController::class)->except(['show']);
    Route::post('subcategories/{subcategory}/move', [SubcategoryController::class, 'move'])->name('subcategories.move');

    Route::resource('items', MenuItemController::class)->except(['show']);
    Route::get('options/categories', [MenuItemController::class, 'categoryOptions'])->name('options.categories');
    Route::get('options/subcategories', [MenuItemController::class, 'subcategoryOptions'])->name('options.subcategories');

    Route::resource('tables', AdminTableController::class)->except(['show']);
    Route::get('tables/{table}/qr', [AdminTableController::class, 'qr'])->name('tables.qr');
    Route::get('tables/{table}/qr.png', [AdminTableController::class, 'qrPng'])->name('tables.qr.png');
    Route::post('tables/{table}/qr/regenerate', [AdminTableController::class, 'regenerate'])->name('tables.qr.regenerate');
    Route::get('qr-sheet', [AdminTableController::class, 'qrSheet'])->name('tables.qr.sheet');
    Route::post('qr-sheet/generate', [AdminTableController::class, 'generateMissingTokens'])->name('tables.qr.bulk');

    Route::resource('offers', OfferController::class)->except(['show']);
    Route::post('offers/{offer}/toggle', [OfferController::class, 'toggle'])->name('offers.toggle');

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');

    Route::get('reservations', [AdminReservationController::class, 'index'])->name('reservations.index');

    Route::get('bills', [AdminBillController::class, 'index'])->name('bills.index');
    Route::get('bills/{bill}', [AdminBillController::class, 'show'])->name('bills.show');

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('daily', [ReportController::class, 'daily'])->name('daily');
        Route::get('monthly', [ReportController::class, 'monthly'])->name('monthly');
        Route::get('custom', [ReportController::class, 'custom'])->name('custom');
        Route::get('popular-items', [ReportController::class, 'popularItems'])->name('popular');
        Route::get('offers-performance', [ReportController::class, 'offersPerformance'])->name('offers');
        Route::get('table-utilization', [ReportController::class, 'tableUtilization'])->name('tables');
        Route::get('export', [ReportController::class, 'export'])->name('export');
    });

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
});

// ---------------------------------------------------------------- waiter
Route::middleware(['auth', 'active', 'role:waiter'])->prefix('waiter')->name('waiter.')->group(function () {
    Route::get('/', [WaiterDashboardController::class, 'index'])->name('dashboard');
    Route::get('tables', [WaiterTableController::class, 'index'])->name('tables.index');

    Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::get('reservations/{reservation}/edit', [ReservationController::class, 'edit'])->name('reservations.edit');
    Route::put('reservations/{reservation}', [ReservationController::class, 'update'])->name('reservations.update');
    Route::post('reservations/{reservation}/arrive', [ReservationController::class, 'arrive'])->name('reservations.arrive');
    Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::post('reservations/{reservation}/no-show', [ReservationController::class, 'noShow'])->name('reservations.no-show');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/items', [OrderController::class, 'addItem'])->name('orders.items.store');
    Route::put('orders/{order}/items/{item}', [OrderController::class, 'updateItem'])->name('orders.items.update');
    Route::delete('orders/{order}/items/{item}', [OrderController::class, 'removeItem'])->name('orders.items.destroy');
    Route::post('orders/{order}/place', [OrderController::class, 'place'])->name('orders.place');
    Route::get('orders/{order}/kot', [OrderController::class, 'kot'])->name('orders.kot');
    Route::post('orders/{order}/served', [OrderController::class, 'served'])->name('orders.served');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});

// --------------------------------------------------------------- cashier
Route::middleware(['auth', 'active', 'role:cashier'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/', [CashierDashboardController::class, 'index'])->name('dashboard');
    Route::get('bills', [BillController::class, 'index'])->name('bills.index');
    Route::get('bills/{bill}', [BillController::class, 'show'])->name('bills.show');
    Route::post('orders/{order}/bill', [BillController::class, 'store'])->name('bills.store');
    Route::post('bills/{bill}/pay', [BillController::class, 'pay'])->name('bills.pay');
    Route::post('bills/{bill}/void', [BillController::class, 'void'])
        ->middleware('throttle:20,1')
        ->name('bills.void');
    Route::get('bills/{bill}/receipt', [BillController::class, 'receipt'])->name('bills.receipt');
});

// --------------------------------------------------------------- kitchen
Route::middleware(['auth', 'active', 'role:kitchen_staff'])->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/', [KitchenController::class, 'index'])->name('index');
    Route::get('feed', [KitchenController::class, 'feed'])->name('feed');
    Route::get('history', [KitchenController::class, 'history'])->name('history');
    Route::post('orders/{order}/start', [KitchenController::class, 'start'])->name('start');
    Route::post('orders/{order}/ready', [KitchenController::class, 'ready'])->name('ready');
});
