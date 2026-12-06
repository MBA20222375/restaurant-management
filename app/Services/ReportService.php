<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\Order;
use App\Models\RestaurantTable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Core sales numbers for a date range.
     *
     * @return array{revenue: float, orders: int, average: float, items_sold: int, discounts: float}
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $bills = Bill::query()->paid()->between($from->toDateString(), $to->toDateString());

        $revenue = (float) (clone $bills)->sum('grand_total');
        $orders = (clone $bills)->count();
        $discounts = (float) (clone $bills)->sum('discount_total');

        $itemsSold = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->sum('order_items.quantity');

        return [
            'revenue' => round($revenue, 2),
            'orders' => $orders,
            'average' => $orders > 0 ? round($revenue / $orders, 2) : 0.0,
            'items_sold' => $itemsSold,
            'discounts' => round($discounts, 2),
        ];
    }

    /**
     * Revenue and bill count per payment method.
     */
    public function paymentBreakdown(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Bill::query()
            ->paid()
            ->between($from->toDateString(), $to->toDateString())
            ->selectRaw('payment_method, COUNT(*) as bills, SUM(grand_total) as revenue')
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get();
    }

    /**
     * Revenue per hour of the day (0-23).
     *
     * @return array<int, float>
     */
    public function hourlySales(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = Bill::query()
            ->paid()
            ->between($from->toDateString(), $to->toDateString())
            ->get(['paid_at', 'grand_total']);

        $hours = array_fill(0, 24, 0.0);

        foreach ($rows as $row) {
            $hour = (int) $row->paid_at->format('G');
            $hours[$hour] = round($hours[$hour] + (float) $row->grand_total, 2);
        }

        return $hours;
    }

    /**
     * Daily revenue inside the range.
     *
     * @return array<string, float>
     */
    public function dailyTrend(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = Bill::query()
            ->paid()
            ->between($from->toDateString(), $to->toDateString())
            ->get(['paid_at', 'grand_total'])
            ->groupBy(fn (Bill $bill) => $bill->paid_at->toDateString());

        $trend = [];
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lte($to)) {
            $key = $cursor->toDateString();
            $trend[$key] = round((float) collect($rows->get($key, []))->sum('grand_total'), 2);
            $cursor->addDay();
        }

        return $trend;
    }

    /**
     * One row per day with revenue, bill count, items sold and average bill.
     *
     * @return Collection<int, array{date: string, revenue: float, orders: int, items: int, average: float}>
     */
    public function dailyRows(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $bills = Bill::query()
            ->paid()
            ->between($from->toDateString(), $to->toDateString())
            ->get(['paid_at', 'grand_total'])
            ->groupBy(fn (Bill $bill) => $bill->paid_at->toDateString());

        $itemRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->get(['bills.paid_at', 'order_items.quantity'])
            ->groupBy(fn ($row) => \Carbon\Carbon::parse($row->paid_at)->toDateString());

        $rows = collect();
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lte($to)) {
            $key = $cursor->toDateString();
            $dayBills = $bills->get($key, collect());
            $revenue = round((float) $dayBills->sum('grand_total'), 2);
            $count = $dayBills->count();

            $rows->push([
                'date' => $key,
                'revenue' => $revenue,
                'orders' => $count,
                'items' => (int) $itemRows->get($key, collect())->sum('quantity'),
                'average' => $count > 0 ? round($revenue / $count, 2) : 0.0,
            ]);

            $cursor->addDay();
        }

        return $rows;
    }

    /**
     * Best selling items by revenue.
     */
    public function topItems(CarbonInterface $from, CarbonInterface $to, int $limit = 5): Collection
    {
        return $this->itemSalesQuery($from, $to)
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    /**
     * Waiter performance by revenue.
     */
    public function topWaiters(CarbonInterface $from, CarbonInterface $to, int $limit = 3): Collection
    {
        return DB::table('bills')
            ->join('orders', 'orders.id', '=', 'bills.order_id')
            ->join('users', 'users.id', '=', 'orders.waiter_id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->selectRaw('users.name as waiter, COUNT(bills.id) as orders, SUM(bills.grand_total) as revenue')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    /**
     * Revenue per menu category.
     */
    public function categorySales(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->leftJoin('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->leftJoin('subcategories', 'subcategories.id', '=', 'menu_items.subcategory_id')
            ->leftJoin('categories', 'categories.id', '=', 'subcategories.category_id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->selectRaw("COALESCE(categories.name, 'Uncategorised') as category, SUM(order_items.line_total) as revenue, SUM(order_items.quantity) as quantity")
            ->groupBy('category')
            ->orderByDesc('revenue')
            ->get();
    }

    /**
     * Per-item statistics for the popular items report.
     */
    public function popularItems(CarbonInterface $from, CarbonInterface $to, ?int $sectionId = null, ?int $categoryId = null, ?int $subcategoryId = null): Collection
    {
        $query = MenuItem::query()
            ->with('subcategory.category.section')
            ->when($sectionId, fn ($q) => $q->whereHas('subcategory.category', fn ($c) => $c->where('section_id', $sectionId)))
            ->when($categoryId, fn ($q) => $q->whereHas('subcategory', fn ($c) => $c->where('category_id', $categoryId)))
            ->when($subcategoryId, fn ($q) => $q->where('subcategory_id', $subcategoryId));

        $sales = $this->itemSalesQuery($from, $to)->get()->keyBy('menu_item_id');
        $totalRevenue = (float) $sales->sum('revenue');

        return $query->get()->map(function (MenuItem $item) use ($sales, $totalRevenue) {
            $row = $sales->get($item->id);

            return (object) [
                'item' => $item,
                'orders' => (int) ($row->orders ?? 0),
                'quantity' => (int) ($row->quantity ?? 0),
                'revenue' => round((float) ($row->revenue ?? 0), 2),
                'share' => $totalRevenue > 0 ? round(((float) ($row->revenue ?? 0)) / $totalRevenue * 100, 1) : 0.0,
            ];
        })->sortByDesc('revenue')->values();
    }

    /**
     * Offer usage: how often the offer was applied and what it cost.
     */
    public function offerPerformance(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $usage = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->whereNotNull('order_items.offer_id')
            ->selectRaw('order_items.offer_id, COUNT(DISTINCT order_items.order_id) as uses, SUM(order_items.discount_amount) as discount, SUM(order_items.line_total) as revenue, SUM(order_items.quantity) as quantity')
            ->groupBy('order_items.offer_id')
            ->get()
            ->keyBy('offer_id');

        return Offer::query()
            ->withCount('menuItems')
            ->get()
            ->map(function (Offer $offer) use ($usage) {
                $row = $usage->get($offer->id);

                return (object) [
                    'offer' => $offer,
                    'uses' => (int) ($row->uses ?? 0),
                    'discount' => round((float) ($row->discount ?? 0), 2),
                    'revenue' => round((float) ($row->revenue ?? 0), 2),
                    'quantity' => (int) ($row->quantity ?? 0),
                    'items_count' => $offer->menu_items_count,
                ];
            })
            ->sortByDesc('uses')
            ->values();
    }

    /**
     * Table usage for the range, with a utilisation rate against 12 open hours a day.
     */
    public function tableUtilization(CarbonInterface $from, CarbonInterface $to, ?string $type = null): Collection
    {
        $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
        $openHours = 12 * $days;

        $rows = DB::table('orders')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->whereNotNull('orders.table_id')
            ->selectRaw('orders.table_id, COUNT(orders.id) as sessions, SUM(bills.grand_total) as revenue')
            ->groupBy('orders.table_id')
            ->get()
            ->keyBy('table_id');

        $durations = DB::table('orders')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->whereNotNull('orders.table_id')
            ->whereNotNull('orders.completed_at')
            ->whereNotNull('orders.placed_at')
            ->get(['orders.table_id', 'orders.placed_at', 'orders.completed_at'])
            ->groupBy('table_id')
            ->map(fn (Collection $orders) => (int) round($orders->sum(
                fn ($order) => \Carbon\Carbon::parse($order->completed_at)->diffInMinutes(\Carbon\Carbon::parse($order->placed_at))
            )));

        return RestaurantTable::query()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('table_number')
            ->get()
            ->map(function (RestaurantTable $table) use ($rows, $durations, $openHours) {
                $row = $rows->get($table->id);
                $sessions = (int) ($row->sessions ?? 0);
                $minutes = (int) ($durations->get($table->id) ?? 0);

                return (object) [
                    'table' => $table,
                    'sessions' => $sessions,
                    'hours' => round($minutes / 60, 1),
                    'average_minutes' => $sessions > 0 ? (int) round($minutes / $sessions) : 0,
                    'revenue' => round((float) ($row->revenue ?? 0), 2),
                    'utilization' => min(100, round(($minutes / 60) / $openHours * 100, 1)),
                ];
            })
            ->sortByDesc('revenue')
            ->values();
    }

    /**
     * Orders that are ready to be billed.
     */
    public function ordersAwaitingBilling(): Collection
    {
        return Order::query()
            ->whereIn('status', Order::BILLABLE_STATUSES)
            ->whereDoesntHave('bill', fn ($q) => $q->where('status', '!=', 'void'))
            ->with(['table', 'waiter'])
            ->latest()
            ->get();
    }

    protected function itemSalesQuery(CarbonInterface $from, CarbonInterface $to)
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('bills', 'bills.order_id', '=', 'orders.id')
            ->where('bills.status', 'paid')
            ->whereBetween('bills.paid_at', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])
            ->selectRaw('order_items.menu_item_id, order_items.name, COUNT(DISTINCT order_items.order_id) as orders, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.menu_item_id', 'order_items.name');
    }
}
