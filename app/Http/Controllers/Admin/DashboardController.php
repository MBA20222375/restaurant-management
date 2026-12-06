<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Models\WaiterCall;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        return view('admin.dashboard', [
            'revenue' => (float) Bill::query()->paid()->whereDate('paid_at', $today)->sum('grand_total'),
            'ordersToday' => Order::query()->whereDate('created_at', $today)->count(),
            'occupiedTables' => RestaurantTable::query()->where('status', 'occupied')->count(),
            'totalTables' => RestaurantTable::query()->count(),
            'pendingOrders' => Order::query()->whereIn('status', Order::KITCHEN_STATUSES)->count(),
            'recentOrders' => Order::query()->with(['table', 'waiter'])->latest()->limit(10)->get(),
            'staffCount' => User::query()->count(),
            'calls' => WaiterCall::query()->with('table')->where('status', 'open')->latest()->get(),
        ]);
    }
}
