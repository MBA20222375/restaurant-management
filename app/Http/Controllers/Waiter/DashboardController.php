<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\WaiterCall;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('waiter.dashboard', [
            'availableTables' => RestaurantTable::query()->available()->orderBy('table_number')->get(),
            'myOrders' => Order::query()
                ->with(['table', 'items'])
                ->where('waiter_id', $user->id)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->latest()
                ->get(),
            'calls' => WaiterCall::query()->with('table')->where('status', 'open')->latest()->get(),
            'reservationsToday' => \App\Models\Reservation::query()
                ->with('table')
                ->whereDate('reservation_date', now()->toDateString())
                ->whereIn('status', ['confirmed', 'arrived'])
                ->orderBy('reservation_time')
                ->get(),
        ]);
    }
}
