<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\KitchenController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\QrController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\SubcategoryController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (Week 5)
|--------------------------------------------------------------------------
| Token authentication with Laravel Sanctum. Every protected route needs
| "Authorization: Bearer {token}". Tokens expire after 24 hours.
|
| Every protected route also carries a role, so a token issued to one kind
| of staff member cannot reach another area of the system. Administrators
| pass every role check.
*/

// ------------------------------------------------------------ public
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('qr/table/{table_number}/{token}', [QrController::class, 'table']);
Route::get('qr/menu', [QrController::class, 'menu']);

// ------------------------------------------------------- authenticated
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('user', [AuthController::class, 'user']);
    Route::put('user/profile', [AuthController::class, 'updateProfile']);
    Route::put('user/password', [AuthController::class, 'updatePassword']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Staff accounts are created by administrators only, as in the Blade app.
    Route::middleware('role:admin')->post('register', [AuthController::class, 'register']);

    // ---------------------------------------------------------- users
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);
    });

    // ----------------------------------------------------------- menu
    // The menu, the tables and the offers are reference data every member of
    // staff may read; only administrators change them.
    Route::get('sections', [SectionController::class, 'index']);
    Route::get('sections/{section}', [SectionController::class, 'show']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/section/{section}', [CategoryController::class, 'bySection']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::get('subcategories', [SubcategoryController::class, 'index']);
    Route::get('subcategories/category/{category}', [SubcategoryController::class, 'byCategory']);
    Route::get('subcategories/{subcategory}', [SubcategoryController::class, 'show']);
    Route::get('menu', [MenuItemController::class, 'index']);
    Route::get('menu/search', [MenuItemController::class, 'search']);
    Route::get('menu/subcategory/{subcategory}', [MenuItemController::class, 'bySubcategory']);
    Route::get('menu/{menuItem}', [MenuItemController::class, 'show']);

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::post('sections', [SectionController::class, 'store']);
        Route::put('sections/{section}', [SectionController::class, 'update']);
        Route::delete('sections/{section}', [SectionController::class, 'destroy']);

        Route::post('categories', [CategoryController::class, 'store']);
        Route::put('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

        Route::post('subcategories', [SubcategoryController::class, 'store']);
        Route::put('subcategories/{subcategory}', [SubcategoryController::class, 'update']);
        Route::delete('subcategories/{subcategory}', [SubcategoryController::class, 'destroy']);

        Route::post('menu', [MenuItemController::class, 'store']);
        Route::put('menu/{menuItem}', [MenuItemController::class, 'update']);
        Route::delete('menu/{menuItem}', [MenuItemController::class, 'destroy']);
        Route::put('menu/{menuItem}/availability', [MenuItemController::class, 'availability']);

        Route::post('tables', [TableController::class, 'store']);
        Route::put('tables/{table}', [TableController::class, 'update']);
        Route::delete('tables/{table}', [TableController::class, 'destroy']);

        Route::post('offers', [OfferController::class, 'store']);
        Route::put('offers/{offer}', [OfferController::class, 'update']);
        Route::delete('offers/{offer}', [OfferController::class, 'destroy']);
    });

    // --------------------------------------------------------- tables
    Route::get('tables', [TableController::class, 'index']);
    Route::get('tables/available', [TableController::class, 'available']);
    Route::get('tables/type/{type}', [TableController::class, 'byType']);
    Route::post('tables/check-availability', [TableController::class, 'checkAvailability']);
    Route::get('tables/{table}', [TableController::class, 'show']);
    Route::get('tables/{table}/qrcode', [TableController::class, 'qrcode']);

    // --------------------------------------------------------- offers
    Route::get('offers', [OfferController::class, 'index']);
    Route::get('offers/active', [OfferController::class, 'active']);
    Route::get('offers/item/{menuItem}', [OfferController::class, 'forItem']);
    Route::get('offers/{offer}', [OfferController::class, 'show']);

    // --------------------------------------------------- reservations
    Route::get('reservations', [ReservationController::class, 'index']);
    Route::get('reservations/date/{date}', [ReservationController::class, 'byDate']);
    Route::get('reservations/{reservation}', [ReservationController::class, 'show']);

    // Front-of-house staff book, move and close reservations.
    Route::middleware('role:waiter,cashier')->group(function () {
        Route::post('reservations', [ReservationController::class, 'store']);
        Route::put('reservations/{reservation}', [ReservationController::class, 'update']);
        Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy']);
        Route::put('reservations/{reservation}/arrive', [ReservationController::class, 'arrive']);
        Route::put('reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
        Route::put('reservations/{reservation}/no-show', [ReservationController::class, 'noShow']);
    });

    // --------------------------------------------------------- orders
    // Any member of staff may read an order (the kitchen needs it to cook);
    // waiters and cashiers take, change and close them.
    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/table/{table}', [OrderController::class, 'byTable']);
    Route::get('orders/{order}', [OrderController::class, 'show']);

    Route::middleware('role:waiter,cashier')->group(function () {
        Route::post('orders', [OrderController::class, 'store']);
        Route::put('orders/{order}', [OrderController::class, 'update']);
        Route::delete('orders/{order}', [OrderController::class, 'destroy']);
        Route::post('orders/{order}/items', [OrderController::class, 'addItem']);
        Route::put('orders/{order}/items/{item}', [OrderController::class, 'updateItem']);
        Route::delete('orders/{order}/items/{item}', [OrderController::class, 'removeItem']);
    });

    // -------------------------------------------------------- kitchen
    Route::middleware('role:kitchen_staff')->prefix('kitchen')->group(function () {
        Route::get('orders/pending', [KitchenController::class, 'pending']);
        Route::get('orders/preparing', [KitchenController::class, 'preparing']);
        Route::get('orders/history', [KitchenController::class, 'history']);
        Route::put('orders/{order}/start', [KitchenController::class, 'start']);
        Route::put('orders/{order}/ready', [KitchenController::class, 'ready']);
    });

    // --------------------------------------------------------- billing
    // Bills carry the money, so only the cashier's desk sees them.
    Route::middleware('role:cashier')->group(function () {
        Route::get('bills', [BillController::class, 'index']);
        Route::get('bills/order/{order}', [BillController::class, 'byOrder']);
        Route::get('bills/{bill}', [BillController::class, 'show']);
        Route::post('bills', [BillController::class, 'store']);
        Route::put('bills/{bill}', [BillController::class, 'update']);
        Route::post('bills/{bill}/payment', [BillController::class, 'payment'])->middleware('throttle:60,1');
        Route::post('bills/{bill}/print', [BillController::class, 'print']);
        Route::post('bills/{bill}/void', [BillController::class, 'void'])->middleware('throttle:20,1');
    });

    // --------------------------------------------------------- reports
    Route::middleware('role:admin')->prefix('reports')->group(function () {
        Route::get('sales/daily', [ReportController::class, 'daily']);
        Route::get('sales/monthly', [ReportController::class, 'monthly']);
        Route::get('sales/custom', [ReportController::class, 'custom']);
        Route::get('popular-items', [ReportController::class, 'popularItems']);
        Route::get('offers-performance', [ReportController::class, 'offersPerformance']);
        Route::get('table-utilization', [ReportController::class, 'tableUtilization']);
        Route::get('export', [ReportController::class, 'export']);
    });
});
