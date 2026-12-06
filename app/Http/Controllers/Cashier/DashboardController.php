<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(): View
    {
        return view('cashier.dashboard', [
            'pendingBills' => Bill::query()
                ->with(['order.table'])
                ->where('status', 'open')
                ->latest()
                ->get(),
            'todayRevenue' => (float) Bill::query()->paid()->whereDate('paid_at', now()->toDateString())->sum('grand_total'),
            'readyOrders' => $this->reports->ordersAwaitingBilling(),
            'recentBills' => Bill::query()
                ->with(['order.table', 'order.waiter'])
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }
}
