<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use Illuminate\Http\JsonResponse;

class KitchenController extends ApiController
{
    public function pending(): JsonResponse
    {
        return $this->ok($this->orders('pending'));
    }

    public function preparing(): JsonResponse
    {
        return $this->ok($this->orders('preparing'));
    }

    public function history(): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'table'])
            ->whereIn('status', ['ready', 'served', 'completed'])
            ->whereDate('updated_at', now()->toDateString())
            ->latest('updated_at')
            ->get();

        return $this->ok($orders->map(fn (Order $order) => $this->payload($order)));
    }

    public function start(Order $order): JsonResponse
    {
        if ($order->status !== 'pending') {
            return $this->fail(__('app.errors.generic'), [], 422);
        }

        $order->forceFill(['status' => 'preparing', 'preparing_at' => now()])->save();

        return $this->ok($this->payload($order->load('items', 'table')), __('app.kitchen.started', ['number' => $order->order_number]));
    }

    public function ready(Order $order): JsonResponse
    {
        if ($order->status !== 'preparing') {
            return $this->fail(__('app.errors.generic'), [], 422);
        }

        $order->forceFill(['status' => 'ready', 'ready_at' => now()])->save();

        return $this->ok($this->payload($order->load('items', 'table')), __('app.kitchen.ready', ['number' => $order->order_number]));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orders(string $status): array
    {
        return Order::query()
            ->with(['items', 'table', 'waiter'])
            ->where('status', $status)
            ->orderBy('placed_at')
            ->get()
            ->map(fn (Order $order) => $this->payload($order))
            ->all();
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
            'table' => $order->table?->table_number,
            'waiter' => $order->waiter?->name,
            'guests' => $order->guests,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'preparing_at' => $order->preparing_at?->toIso8601String(),
            'minutes_elapsed' => $order->elapsedMinutes(),
            'urgency' => $order->urgency(),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->name,
                'quantity' => $item->quantity,
                'special_instructions' => $item->special_instructions,
            ])->all(),
        ];
    }
}
