<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Order;
use App\Models\User;
use App\Services\BillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class BillController extends Controller
{
    public function __construct(private readonly BillService $bills) {}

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

        return view('cashier.bills.index', [
            'bills' => $bills,
            'waiters' => User::where('role', User::ROLE_WAITER)->orderBy('name')->get(),
            'statuses' => Bill::STATUSES,
            'methods' => Bill::PAYMENT_METHODS,
        ]);
    }

    public function show(Bill $bill): View
    {
        $bill->load(['order.items', 'order.table', 'order.waiter', 'cashier', 'voider']);

        return view('cashier.bills.show', ['bill' => $bill]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        try {
            $bill = $this->bills->generate($order, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['bill' => $exception->getMessage()]);
        }

        return redirect()
            ->route('cashier.bills.show', $bill)
            ->with('status', __('app.billing.generated', ['number' => $bill->bill_number]));
    }

    public function pay(Request $request, Bill $bill): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(Bill::PAYMENT_METHODS)],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($bill->status === 'paid') {
            return back()->withErrors(['bill' => __('app.billing.already_paid')]);
        }

        if ($data['payment_method'] === 'cash') {
            $received = (float) ($data['amount_received'] ?? 0);

            if ($received + 0.001 < (float) $bill->grand_total) {
                return back()->withInput()->withErrors(['amount_received' => __('app.billing.change_short')]);
            }
        }

        try {
            $this->bills->pay($bill, $data['payment_method'], $data['amount_received'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['bill' => $exception->getMessage()]);
        }

        return redirect()
            ->route('cashier.bills.receipt', $bill)
            ->with('status', __('app.billing.paid'));
    }

    public function void(Request $request, Bill $bill): RedirectResponse
    {
        $data = $request->validate([
            'admin_password' => ['required', 'string'],
            'void_reason' => ['required', 'string', 'max:255'],
        ]);

        // The manager override is a password check, so it gets the same budget
        // as a sign-in attempt instead of unlimited guesses.
        $throttleKey = 'bill-void:'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            abort(429, __('app.auth.throttled'));
        }

        $authorised = User::where('role', User::ROLE_ADMIN)->get()
            ->contains(fn (User $admin) => Hash::check($data['admin_password'], $admin->password));

        if (! $authorised) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors(['admin_password' => __('app.billing.void_wrong_password')]);
        }

        RateLimiter::clear($throttleKey);

        $this->bills->void($bill, $request->user(), $data['void_reason']);

        return redirect()
            ->route('cashier.bills.show', $bill)
            ->with('status', __('app.billing.voided'));
    }

    public function receipt(Bill $bill): View
    {
        $bill->load(['order.items', 'order.table', 'order.waiter', 'cashier']);

        return view('cashier.bills.receipt', ['bill' => $bill]);
    }
}
