<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantTable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableController extends Controller
{
    public function index(Request $request): View
    {
        $tables = RestaurantTable::query()->orderBy('table_number')->get();

        $activeOrders = Order::query()
            ->with('waiter')
            ->whereNotNull('table_id')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->get()
            ->keyBy('table_id');

        return view('waiter.tables', [
            'tables' => $tables,
            'activeOrders' => $activeOrders,
        ]);
    }
}
