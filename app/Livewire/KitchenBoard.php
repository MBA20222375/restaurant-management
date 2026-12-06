<?php

namespace App\Livewire;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Kitchen display')]
class KitchenBoard extends Component
{
    public function start(int $orderId): void
    {
        $order = Order::find($orderId);

        if (! $order || $order->status !== 'pending') {
            $this->addError('order', __('app.errors.generic'));

            return;
        }

        $order->forceFill(['status' => 'preparing', 'preparing_at' => now()])->save();

        $this->dispatch('kitchen-updated');
    }

    public function ready(int $orderId): void
    {
        $order = Order::find($orderId);

        if (! $order || $order->status !== 'preparing') {
            $this->addError('order', __('app.errors.generic'));

            return;
        }

        $order->forceFill(['status' => 'ready', 'ready_at' => now()])->save();

        $this->dispatch('kitchen-updated');
    }

    public function render()
    {
        $orders = Order::query()
            ->with(['items', 'table', 'waiter'])
            ->whereIn('status', Order::KITCHEN_STATUSES)
            ->orderBy('placed_at')
            ->get();

        return view('livewire.kitchen-board', [
            'pending' => $orders->where('status', 'pending')->values(),
            'preparing' => $orders->where('status', 'preparing')->values(),
            'updatedAt' => now(),
        ]);
    }
}
