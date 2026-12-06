<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly OfferService $offers) {}

    /**
     * Open a new (draft) order. Nothing reaches the kitchen until it is placed.
     */
    public function create(array $data, ?User $waiter = null): Order
    {
        return Order::create([
            'order_number' => NumberGenerator::next(Order::class, 'order_number', 'ORD'),
            'reservation_id' => $data['reservation_id'] ?? null,
            'table_id' => $data['table_id'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? null,
            'guests' => $data['guests'] ?? 1,
            'waiter_id' => $waiter?->id ?? ($data['waiter_id'] ?? null),
            'status' => 'draft',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Add an item to an order, applying the best active offer at this moment.
     */
    public function addItem(Order $order, MenuItem $item, int $quantity = 1, ?string $instructions = null): OrderItem
    {
        $pricing = $this->offers->priceFor($item);
        $quantity = max(1, $quantity);

        /** @var OrderItem $orderItem */
        $orderItem = $order->items()->create([
            'menu_item_id' => $item->id,
            'name' => $item->name,
            'quantity' => $quantity,
            'unit_price' => $pricing['original'],
            'offer_id' => $pricing['offer']?->id,
            'offer_name' => $pricing['offer']?->name,
            'discount_amount' => round($pricing['discount'] * $quantity, 2),
            'line_total' => round($pricing['price'] * $quantity, 2),
            'special_instructions' => $instructions,
        ]);

        $this->recalculate($order);

        return $orderItem;
    }

    /**
     * Recalculate every money field on the order from its items.
     */
    public function recalculate(Order $order): Order
    {
        $items = $order->items()->get();

        $subtotal = 0.0;
        $discount = 0.0;
        $net = 0.0;

        foreach ($items as $item) {
            $subtotal += (float) $item->unit_price * $item->quantity;
            $discount += (float) $item->discount_amount;
            $net += (float) $item->line_total;
        }

        $taxPercent = (float) setting('tax_percent', 5);
        $servicePercent = (float) setting('service_percent', 0);

        $tax = round($net * $taxPercent / 100, 2);
        $service = round($net * $servicePercent / 100, 2);

        $order->forceFill([
            'subtotal' => round($subtotal, 2),
            'discount_total' => round($discount, 2),
            'tax_total' => $tax,
            'service_total' => $service,
            'grand_total' => round($net + $tax + $service, 2),
        ])->save();

        return $order;
    }

    /**
     * Send the order to the kitchen: status pending, table occupied.
     */
    public function place(Order $order): Order
    {
        DB::transaction(function () use ($order) {
            $order->forceFill([
                'status' => 'pending',
                'placed_at' => now(),
            ])->save();

            if ($order->table) {
                $order->table->forceFill(['status' => 'occupied'])->save();
            }

            if ($order->reservation && $order->reservation->status === 'confirmed') {
                $order->reservation->forceFill(['status' => 'arrived'])->save();
            }
        });

        return $order;
    }

    public function markServed(Order $order): Order
    {
        $order->forceFill(['status' => 'served', 'served_at' => now()])->save();

        return $order;
    }

    public function cancel(Order $order): Order
    {
        DB::transaction(function () use ($order) {
            $order->forceFill(['status' => 'cancelled'])->save();

            if ($order->table && ! $order->table->orders()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where('id', '!=', $order->id)
                ->exists()) {
                $order->table->forceFill(['status' => 'available'])->save();
            }
        });

        return $order;
    }

    /**
     * Release the table once the order is fully paid.
     */
    public function complete(Order $order): Order
    {
        DB::transaction(function () use ($order) {
            $order->forceFill(['status' => 'completed', 'completed_at' => now()])->save();

            if ($order->table) {
                $order->table->forceFill(['status' => 'available'])->save();
            }

            if ($order->reservation) {
                $order->reservation->forceFill(['status' => 'completed'])->save();
            }
        });

        return $order;
    }
}
