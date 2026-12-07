<?php

namespace App\Http\Controllers\Api;

use App\Models\Bill;
use App\Models\Order;
use App\Models\User;
use App\Services\BillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use RuntimeException;

class BillController extends ApiController
{
    public function __construct(private readonly BillService $bills) {}

    public function index(Request $request): JsonResponse
    {
        $bills = Bill::query()
            ->with(['order.table', 'cashier'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest()
            ->paginate(20);

        return $this->ok($bills);
    }

    public function show(Bill $bill): JsonResponse
    {
        return $this->ok($this->payload($bill->load(['order.items', 'order.table', 'order.waiter', 'cashier'])));
    }

    public function byOrder(Order $order): JsonResponse
    {
        $bill = $order->bill;

        if (! $bill) {
            return $this->fail(__('app.errors.not_found'), [], 404);
        }

        return $this->ok($this->payload($bill->load(['order.items', 'order.table', 'cashier'])));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
        ]);

        $order = Order::findOrFail($data['order_id']);

        try {
            $bill = $this->bills->generate($order, $request->user());
        } catch (RuntimeException $exception) {
            return $this->fail($exception->getMessage(), [], 422);
        }

        return $this->ok($this->payload($bill->load(['order.items', 'order.table'])), __('app.billing.generated', ['number' => $bill->bill_number]), 201);
    }

    public function update(Request $request, Bill $bill): JsonResponse
    {
        $data = $request->validate([
            'payment_method' => ['nullable', Rule::in(Bill::PAYMENT_METHODS)],
            'payment_status' => ['nullable', Rule::in(Bill::PAYMENT_STATUSES)],
        ]);

        // Marking a bill paid goes through the payment service, which records
        // the amount, the paid time and closes the order. Writing the status
        // straight onto the row left a paid bill with no payment behind it.
        if (($data['payment_status'] ?? null) === 'paid') {
            $method = $data['payment_method'] ?? $bill->payment_method ?? 'cash';

            try {
                $this->bills->pay($bill, $method, null);
            } catch (RuntimeException $exception) {
                return $this->fail($exception->getMessage(), [], 422);
            }

            return $this->ok($this->payload($bill->refresh()->load('order.items')), __('app.common.updated_success'));
        }

        $bill->update(array_filter([
            'payment_method' => $data['payment_method'] ?? null,
            'payment_status' => $data['payment_status'] ?? null,
        ], fn ($value) => $value !== null));

        return $this->ok($this->payload($bill->refresh()->load('order.items')), __('app.common.updated_success'));
    }

    public function payment(Request $request, Bill $bill): JsonResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(Bill::PAYMENT_METHODS)],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->bills->pay($bill, $data['payment_method'], $data['amount_received'] ?? null);
        } catch (RuntimeException $exception) {
            return $this->fail($exception->getMessage(), [], 422);
        }

        return $this->ok($this->payload($bill->refresh()->load(['order.items', 'order.table'])), __('app.billing.paid'));
    }

    public function print(Bill $bill): JsonResponse
    {
        $bill->load(['order.items', 'order.table', 'order.waiter', 'cashier']);

        return $this->ok($this->payload($bill) + [
            'receipt' => [
                'restaurant' => setting('restaurant_name'),
                'address' => setting('restaurant_address'),
                'phone' => setting('restaurant_phone'),
                'footer' => setting('receipt_footer'),
            ],
            'printed_at' => now()->toIso8601String(),
        ], __('app.billing.receipt'));
    }

    public function void(Request $request, Bill $bill): JsonResponse
    {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
            'admin_password' => ['nullable', 'string'],
        ]);

        $user = $request->user();

        // The manager override is a password check, so it gets the same budget
        // as a sign-in attempt instead of unlimited guesses.
        $throttleKey = 'bill-void:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return $this->fail(__('app.auth.throttled'), [], 429);
        }

        $authorised = $user->isAdmin();

        if (! $authorised && ! empty($data['admin_password'])) {
            $authorised = User::where('role', User::ROLE_ADMIN)->get()
                ->contains(fn (User $admin) => Hash::check($data['admin_password'], $admin->password));
        }

        if (! $authorised) {
            RateLimiter::hit($throttleKey, 60);

            return $this->fail(__('app.billing.void_wrong_password'), [], 403);
        }

        RateLimiter::clear($throttleKey);

        $this->bills->void($bill, $user, $data['void_reason']);

        return $this->ok($this->payload($bill->refresh()->load('order.items')), __('app.billing.voided'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Bill $bill): array
    {
        return [
            'id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'order_id' => $bill->order_id,
            'order_number' => $bill->order?->order_number,
            'table' => $bill->order?->table?->table_number,
            'customer_name' => $bill->order?->customer_name,
            'waiter' => $bill->order?->waiter?->name,
            'cashier' => $bill->cashier?->name,
            'subtotal' => (float) $bill->subtotal,
            'discount_total' => (float) $bill->discount_total,
            'tax_total' => (float) $bill->tax_total,
            'service_total' => (float) $bill->service_total,
            'grand_total' => (float) $bill->grand_total,
            'payment_method' => $bill->payment_method,
            'payment_status' => $bill->payment_status,
            'status' => $bill->status,
            'amount_received' => $bill->amount_received !== null ? (float) $bill->amount_received : null,
            'change_amount' => $bill->change_amount !== null ? (float) $bill->change_amount : null,
            'generated_at' => $bill->generated_at?->toIso8601String(),
            'paid_at' => $bill->paid_at?->toIso8601String(),
            'items' => $bill->order?->items?->map(fn ($item) => [
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'offer_name' => $item->offer_name,
                'discount_amount' => (float) $item->discount_amount,
                'line_total' => (float) $item->line_total,
                'special_instructions' => $item->special_instructions,
            ])->all() ?? [],
        ];
    }
}
