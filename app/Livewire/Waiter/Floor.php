<?php

namespace App\Livewire\Waiter;

use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\WaiterCall;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Floor')]
class Floor extends Component
{
    public string $statusFilter = '';

    public string $notice = '';

    public function clearTable(int $id): void
    {
        $table = RestaurantTable::findOrFail($id);

        $busy = $table->orders()->whereNotIn('status', ['completed', 'cancelled'])->exists()
            || $table->reservations()->whereIn('status', ['confirmed', 'arrived'])->exists();

        if ($busy) {
            $this->addError('floor', __('app.errors.table_busy'));

            return;
        }

        $table->forceFill(['status' => 'available'])->save();
        $this->notice = __('app.tables.available_now').': '.$table->table_number;
    }

    public function handleCall(int $id): void
    {
        $call = WaiterCall::findOrFail($id);
        $call->update(['status' => 'handled', 'handled_by' => auth()->id()]);
        $this->notice = __('app.tables.call_handled');
    }

    public function render()
    {
        $tables = RestaurantTable::query()
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('table_number')
            ->get();

        $activeOrders = Order::query()
            ->with('waiter')
            ->whereNotNull('table_id')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->get()
            ->keyBy('table_id');

        $calls = WaiterCall::query()
            ->with('table')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('livewire.waiter.floor', [
            'tables' => $tables,
            'activeOrders' => $activeOrders,
            'calls' => $calls,
            'statuses' => RestaurantTable::STATUSES,
        ]);
    }
}
