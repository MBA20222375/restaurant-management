<?php

namespace App\Livewire\Waiter;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Section;
use App\Services\OfferService;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Order')]
class OrderPanel extends Component
{
    public Order $order;

    public string $search = '';

    /** @var array<int, int> */
    public array $quantities = [];

    /** @var array<int, string> */
    public array $instructions = [];

    /** @var array<int, int> */
    public array $itemQuantities = [];

    public function mount(Order $order): void
    {
        $this->order = $order;
        $this->syncQuantities();
    }

    private function syncQuantities(): void
    {
        $this->order->loadMissing('items');

        foreach ($this->order->items as $item) {
            if (! isset($this->itemQuantities[$item->id])) {
                $this->itemQuantities[$item->id] = (int) $item->quantity;
            }
        }
    }

    public function addItem(int $menuItemId, OrderService $orders): void
    {
        if (! $this->order->isEditable()) {
            $this->addError('order', __('app.orders.not_editable'));

            return;
        }

        $item = MenuItem::find($menuItemId);

        if (! $item || ! $item->isAvailable()) {
            $this->addError('menu_item_id', __('app.status.availability.out_of_stock'));

            return;
        }

        $quantity = max(1, min(50, (int) ($this->quantities[$menuItemId] ?? 1)));
        $instructions = trim((string) ($this->instructions[$menuItemId] ?? ''));

        $orders->addItem($this->order, $item, $quantity, $instructions !== '' ? $instructions : null);

        $this->quantities[$menuItemId] = 1;
        $this->instructions[$menuItemId] = '';
        $this->order->refresh();

        session()->flash('status', __('app.orders.item_added'));
    }

    public function updateQuantity(int $itemId, OrderService $orders): void
    {
        if (! $this->order->isEditable()) {
            $this->addError('order', __('app.orders.not_editable'));

            return;
        }

        $item = OrderItem::where('order_id', $this->order->id)->find($itemId);

        if (! $item) {
            return;
        }

        $quantity = max(1, min(50, (int) ($this->itemQuantities[$itemId] ?? $item->quantity)));
        $this->itemQuantities[$itemId] = $quantity;
        $oldQuantity = max(1, (int) $item->quantity);
        $unitDiscount = (float) $item->discount_amount / $oldQuantity;

        $item->update([
            'quantity' => $quantity,
            'discount_amount' => round($unitDiscount * $quantity, 2),
            'line_total' => round(((float) $item->unit_price - $unitDiscount) * $quantity, 2),
        ]);

        $orders->recalculate($this->order);
        $this->order->refresh();
        $this->syncQuantities();

        session()->flash('status', __('app.orders.item_updated'));
    }

    public function removeItem(int $itemId, OrderService $orders): void
    {
        if (! $this->order->isEditable()) {
            $this->addError('order', __('app.orders.not_editable'));

            return;
        }

        $item = OrderItem::where('order_id', $this->order->id)->find($itemId);

        if (! $item) {
            return;
        }

        $item->delete();
        $orders->recalculate($this->order);
        $this->order->refresh();
        unset($this->itemQuantities[$itemId]);

        session()->flash('status', __('app.orders.item_removed'));
    }

    public function place(OrderService $orders)
    {
        if (! $this->order->isEditable()) {
            $this->addError('order', __('app.orders.not_editable'));

            return null;
        }

        if ($this->order->items()->count() === 0) {
            $this->addError('order', __('app.common.no_items'));

            return null;
        }

        $orders->place($this->order);

        session()->flash('status', __('app.orders.placed', ['number' => $this->order->order_number]));

        return $this->redirectRoute('waiter.orders.kot', ['order' => $this->order], navigate: true);
    }

    public function served(OrderService $orders): void
    {
        if ($this->order->status !== 'ready') {
            $this->addError('order', __('app.errors.generic'));

            return;
        }

        $orders->markServed($this->order);
        $this->order->refresh();

        session()->flash('status', __('app.orders.served'));
    }

    public function cancel(OrderService $orders)
    {
        if (in_array($this->order->status, ['completed', 'cancelled'], true)) {
            $this->addError('order', __('app.orders.not_editable'));

            return null;
        }

        $orders->cancel($this->order);

        return $this->redirectRoute('waiter.orders.index', navigate: true);
    }

    public function render(OfferService $offers)
    {
        $this->order->load(['items', 'table', 'waiter', 'bill', 'reservation']);

        $menuItems = MenuItem::query()
            ->with('subcategory.category')
            ->where('availability', 'available')
            ->whereHas('subcategory', fn ($query) => $query->where('is_active', true))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('name_ar', 'like', $term));
            })
            ->orderBy('name')
            ->get();

        return view('livewire.waiter.order-panel', [
            'editable' => $this->order->isEditable(),
            'sections' => Section::active()->orderBy('display_order')->get(),
            'menuBySection' => $menuItems->groupBy(fn (MenuItem $item) => $item->section()?->id ?? 0),
            'prices' => $offers->priceMap($menuItems),
        ]);
    }
}
