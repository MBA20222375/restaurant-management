<?php

namespace App\Http\Controllers\Api;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantTable;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends ApiController
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->with(['table', 'waiter', 'items', 'bill'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('waiter_id'), fn ($q) => $q->where('waiter_id', $request->integer('waiter_id')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->date('date')))
            ->latest()
            ->paginate(20);

        return $this->ok($orders);
    }

    public function byTable(RestaurantTable $table): JsonResponse
    {
        $orders = $table->orders()->with(['items', 'bill'])->latest()->get();

        return $this->ok($orders->map(fn (Order $order) => $this->payload($order)));
    }

    public function show(Order $order): JsonResponse
    {
        return $this->ok($this->payload($order->load(['items', 'table', 'waiter', 'bill'])));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'regex:/^[0-9]{10,15}$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'table_id' => ['nullable', 'exists:tables,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.menu_item_id' => ['required_with:items', 'exists:menu_items,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'items.*.special_instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $this->orders->create($data, $request->user());

        foreach ($data['items'] ?? [] as $row) {
            $item = MenuItem::find($row['menu_item_id']);

            if ($item) {
                $this->orders->addItem($order, $item, (int) ($row['quantity'] ?? 1), $row['special_instructions'] ?? null);
            }
        }

        return $this->ok($this->payload($order->refresh()->load('items')), __('app.orders.created', ['number' => $order->order_number]), 201);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $target = $data['status'];
        $current = $order->status;

        // Only the three moves the front of house owns are accepted here.
        // "preparing" and "ready" belong to the kitchen board, and "completed"
        // is set when the bill is paid, so neither can be forced through this
        // endpoint.
        if (! in_array($target, ['pending', 'served', 'cancelled'], true)) {
            return $this->fail(__('app.errors.generic'), [], 422);
        }

        if ($target === 'pending') {
            if ($current !== 'draft') {
                return $this->fail(__('app.orders.not_editable'), [], 422);
            }

            if ($order->items()->count() === 0) {
                return $this->fail(__('app.common.no_items'), [], 422);
            }

            $this->orders->place($order);
        } elseif ($target === 'served') {
            if ($current !== 'ready') {
                return $this->fail(__('app.errors.generic'), [], 422);
            }

            $this->orders->markServed($order);
        } else {
            if (in_array($current, ['completed', 'cancelled'], true)) {
                return $this->fail(__('app.orders.not_editable'), [], 422);
            }

            $this->orders->cancel($order);
        }

        return $this->ok($this->payload($order->refresh()->load('items')), __('app.common.updated_success'));
    }

    public function destroy(Order $order): JsonResponse
    {
        $this->orders->cancel($order);

        return $this->ok(null, __('app.orders.cancelled'));
    }

    public function addItem(Request $request, Order $order): JsonResponse
    {
        if (! $order->isEditable()) {
            return $this->fail(__('app.orders.not_editable'), [], 422);
        }

        $data = $request->validate([
            'menu_item_id' => ['required', 'exists:menu_items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'special_instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $item = MenuItem::findOrFail($data['menu_item_id']);
        $line = $this->orders->addItem($order, $item, (int) $data['quantity'], $data['special_instructions'] ?? null);

        return $this->ok($this->payload($order->refresh()->load('items')), __('app.orders.item_added'), 201);
    }

    public function updateItem(Request $request, Order $order, OrderItem $item): JsonResponse
    {
        abort_unless((int) $item->order_id === (int) $order->id, 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'special_instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $oldQuantity = max(1, (int) $item->quantity);
        $unitDiscount = (float) $item->discount_amount / $oldQuantity;
        $quantity = (int) $data['quantity'];

        $item->update([
            'quantity' => $quantity,
            'special_instructions' => $data['special_instructions'] ?? null,
            'discount_amount' => round($unitDiscount * $quantity, 2),
            'line_total' => round(((float) $item->unit_price - $unitDiscount) * $quantity, 2),
        ]);

        $this->orders->recalculate($order);

        return $this->ok($this->payload($order->refresh()->load('items')), __('app.orders.item_updated'));
    }

    public function removeItem(Order $order, OrderItem $item): JsonResponse
    {
        abort_unless($item->order_id === $order->id, 404);

        $item->delete();
        $this->orders->recalculate($order);

        return $this->ok($this->payload($order->refresh()->load('items')), __('app.orders.item_removed'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'guests' => $order->guests,
            'table' => $order->table?->only(['id', 'table_number']),
            'waiter' => $order->waiter?->only(['id', 'name']),
            'subtotal' => (float) $order->subtotal,
            'discount_total' => (float) $order->discount_total,
            'tax_total' => (float) $order->tax_total,
            'service_total' => (float) $order->service_total,
            'grand_total' => (float) $order->grand_total,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'items' => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'menu_item_id' => $item->menu_item_id,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'offer_name' => $item->offer_name,
                'discount_amount' => (float) $item->discount_amount,
                'line_total' => (float) $item->line_total,
                'special_instructions' => $item->special_instructions,
            ])->all(),
            'bill_id' => $order->bill?->id,
        ];
    }
}
