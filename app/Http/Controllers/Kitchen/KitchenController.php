<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function index(): View
    {
        return view('kitchen.index', $this->boardData());
    }

    public function feed(): JsonResponse
    {
        return response()->json($this->boardData());
    }

    public function start(Order $order): RedirectResponse
    {
        if ($order->status !== 'pending') {
            return back()->withErrors(['order' => __('app.errors.generic')]);
        }

        $order->forceFill(['status' => 'preparing', 'preparing_at' => now()])->save();

        return back()->with('status', __('app.kitchen.started', ['number' => $order->order_number]));
    }

    public function ready(Order $order): RedirectResponse
    {
        if ($order->status !== 'preparing') {
            return back()->withErrors(['order' => __('app.errors.generic')]);
        }

        $order->forceFill(['status' => 'ready', 'ready_at' => now()])->save();

        return back()->with('status', __('app.kitchen.ready', ['number' => $order->order_number]));
    }

    public function history(): View
    {
        return view('kitchen.history', [
            'orders' => Order::query()
                ->with(['items', 'table'])
                ->whereIn('status', ['ready', 'served', 'completed'])
                ->whereDate('updated_at', now()->toDateString())
                ->latest('updated_at')
                ->get(),
        ]);
    }

    /**
     * Data used by both the first render and the 15 second refresh.
     *
     * @return array<string, mixed>
     */
    private function boardData(): array
    {
        $orders = Order::query()
            ->with(['items', 'table', 'waiter'])
            ->whereIn('status', Order::KITCHEN_STATUSES)
            ->orderBy('placed_at')
            ->get();

        return [
            'pending' => $orders->where('status', 'pending')->values()->map(fn (Order $order) => $this->serialize($order)),
            'preparing' => $orders->where('status', 'preparing')->values()->map(fn (Order $order) => $this->serialize($order)),
            'updatedAt' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Order $order): array
    {
        return [
            'id' => $order->id,
            'number' => $order->order_number,
            'table' => $order->table?->table_number,
            'status' => $order->status,
            'urgency' => $order->urgency(),
            'minutes' => $order->status === 'preparing' && $order->preparing_at
                ? (int) $order->preparing_at->diffInMinutes(now())
                : $order->elapsedMinutes(),
            'placed_at' => $order->placed_at?->toIso8601String(),
            'waiter' => $order->waiter?->name,
            'guests' => $order->guests,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->name,
                'quantity' => $item->quantity,
                'instructions' => $item->special_instructions,
            ])->all(),
        ];
    }
}
