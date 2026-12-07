<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Section;
use App\Services\OfferService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly OfferService $offers,
    ) {}

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['table', 'waiter', 'bill'])
            ->when(
                ! $request->user()->isAdmin() && ! $request->boolean('all'),
                fn ($q) => $q->where('waiter_id', $request->user()->id)
            )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('waiter.orders.index', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function create(Request $request): View
    {
        $reservation = $request->filled('reservation')
            ? Reservation::with('table')->find($request->integer('reservation'))
            : null;

        return view('waiter.orders.create', [
            'reservation' => $reservation,
            'tables' => RestaurantTable::query()
                ->whereIn('status', ['available', 'reserved'])
                ->orderBy('table_number')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'table_id' => ['required', 'exists:tables,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $table = RestaurantTable::findOrFail($data['table_id']);

        if (! $table->fits((int) $data['guests'])) {
            return back()->withInput()->withErrors([
                'table_id' => __('app.reservations.party_too_large', ['min' => $table->min_members, 'max' => $table->max_members]),
            ]);
        }

        $order = $this->orders->create($data, $request->user());

        return redirect()
            ->route('waiter.orders.show', $order)
            ->with('status', __('app.orders.created', ['number' => $order->order_number]));
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'table', 'waiter', 'bill', 'reservation']);

        $items = MenuItem::query()
            ->with('subcategory.category')
            ->where('availability', 'available')
            ->whereHas('subcategory', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        return view('waiter.orders.show', [
            'order' => $order,
            'sections' => Section::active()->orderBy('display_order')->get(),
            'menuItems' => $items,
            'prices' => $this->offers->priceMap($items),
        ]);
    }

    public function addItem(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        if (! $order->isEditable()) {
            return back()->withErrors(['order' => __('app.orders.not_editable')]);
        }

        $data = $request->validate([
            'menu_item_id' => ['required', 'exists:menu_items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'special_instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $item = MenuItem::findOrFail($data['menu_item_id']);

        if (! $item->isAvailable()) {
            return back()->withErrors(['menu_item_id' => __('app.status.availability.out_of_stock')]);
        }

        $this->orders->addItem($order, $item, (int) $data['quantity'], $data['special_instructions'] ?? null);

        return back()->with('status', __('app.orders.item_added'));
    }

    public function updateItem(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        abort_unless((int) $item->order_id === (int) $order->id, 404);

        if (! $order->isEditable()) {
            return back()->withErrors(['order' => __('app.orders.not_editable')]);
        }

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

        return back()->with('status', __('app.orders.item_updated'));
    }

    public function removeItem(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        abort_unless((int) $item->order_id === (int) $order->id, 404);

        if (! $order->isEditable()) {
            return back()->withErrors(['order' => __('app.orders.not_editable')]);
        }

        $item->delete();
        $this->orders->recalculate($order);

        return back()->with('status', __('app.orders.item_removed'));
    }

    public function place(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        if (! $order->isEditable()) {
            return back()->withErrors(['order' => __('app.orders.not_editable')]);
        }

        if ($order->items()->count() === 0) {
            return back()->withErrors(['order' => __('app.common.no_items')]);
        }

        $this->orders->place($order);

        // Straight to the kitchen ticket so the browser can auto-print it.
        return redirect()
            ->route('waiter.orders.kot', $order)
            ->with('status', __('app.orders.placed', ['number' => $order->order_number]));
    }

    /**
     * Printable kitchen order ticket (auto-prints when opened).
     */
    /**
     * A waiter works the orders they took; managers may work any of them.
     */
    private function authorizeOrder(Request $request, Order $order): void
    {
        $user = $request->user();

        abort_unless(
            $user->isAdmin() || (int) $order->waiter_id === (int) $user->id,
            403,
            __('app.errors.forbidden'),
        );
    }

    public function kot(Order $order): View
    {
        $order->load(['items', 'table', 'waiter']);

        return view('waiter.orders.kot', ['order' => $order]);
    }

    public function served(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        if ($order->status !== 'ready') {
            return back()->withErrors(['order' => __('app.errors.generic')]);
        }

        $this->orders->markServed($order);

        return back()->with('status', __('app.orders.served'));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        if (in_array($order->status, ['completed', 'cancelled'], true)) {
            return back()->withErrors(['order' => __('app.orders.not_editable')]);
        }

        $this->orders->cancel($order);

        return redirect()->route('waiter.orders.index')->with('status', __('app.orders.cancelled'));
    }
}
