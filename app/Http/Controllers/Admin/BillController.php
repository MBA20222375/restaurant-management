<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        $bills = Bill::query()
            ->with(['order.table', 'order.waiter', 'cashier'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method', $request->string('method')))
            ->when($request->filled('waiter'), fn ($q) => $q->whereHas('order', fn ($o) => $o->where('waiter_id', $request->integer('waiter'))))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where('bill_number', 'like', $term)
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $term)->orWhere('customer_name', 'like', $term));
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.bills.index', [
            'bills' => $bills,
            'waiters' => User::where('role', User::ROLE_WAITER)->orderBy('name')->get(),
            'statuses' => Bill::STATUSES,
            'methods' => Bill::PAYMENT_METHODS,
        ]);
    }

    public function show(Bill $bill): View
    {
        $bill->load(['order.items', 'order.table', 'order.waiter', 'cashier', 'voider']);

        return view('admin.bills.show', ['bill' => $bill]);
    }
}
