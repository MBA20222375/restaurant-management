<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BillService
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * Raise the bill for an order, copying the order totals onto it.
     */
    public function generate(Order $order, ?User $cashier = null): Bill
    {
        if ($order->bill && $order->bill->status !== 'void') {
            return $order->bill;
        }

        if (! in_array($order->status, Order::BILLABLE_STATUSES, true) && ! $order->isKitchenActive()) {
            throw new RuntimeException(__('app.errors.not_billable'));
        }

        $this->orders->recalculate($order);

        return Bill::updateOrCreate(
            ['order_id' => $order->id],
            [
                'bill_number' => $order->bill?->bill_number
                    ?? NumberGenerator::next(Bill::class, 'bill_number', 'BILL'),
                'cashier_id' => $cashier?->id,
                'subtotal' => $order->subtotal,
                'discount_total' => $order->discount_total,
                'tax_total' => $order->tax_total,
                'service_total' => $order->service_total,
                'grand_total' => $order->grand_total,
                'payment_status' => 'pending',
                'status' => 'open',
                'generated_at' => now(),
                'paid_at' => null,
                'voided_at' => null,
                'voided_by' => null,
                'void_reason' => null,
            ]
        );
    }

    /**
     * Record the payment and close the order.
     */
    public function pay(Bill $bill, string $method, ?float $amountReceived = null): Bill
    {
        if ($bill->status === 'void') {
            throw new RuntimeException(__('app.errors.bill_void'));
        }

        DB::transaction(function () use ($bill, $method, $amountReceived) {
            $received = $method === 'cash'
                ? (float) ($amountReceived ?? $bill->grand_total)
                : (float) $bill->grand_total;

            $bill->forceFill([
                'payment_method' => $method,
                'amount_received' => $received,
                'change_amount' => round(max(0, $received - (float) $bill->grand_total), 2),
                'payment_status' => 'paid',
                'status' => 'paid',
                'paid_at' => now(),
            ])->save();

            $this->orders->complete($bill->order);
        });

        return $bill->refresh();
    }

    public function void(Bill $bill, User $user, string $reason): Bill
    {
        DB::transaction(function () use ($bill, $user, $reason) {
            $bill->forceFill([
                'status' => 'void',
                'payment_status' => 'pending',
                'voided_at' => now(),
                'voided_by' => $user->id,
                'void_reason' => $reason,
            ])->save();

            if ($bill->order && $bill->order->status === 'completed') {
                $bill->order->forceFill(['status' => 'served', 'completed_at' => null])->save();
            }
        });

        return $bill->refresh();
    }
}
