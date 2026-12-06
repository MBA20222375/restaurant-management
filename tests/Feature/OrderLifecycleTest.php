<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_full_flow_from_waiter_order_to_paid_bill(): void
    {
        $waiter = $this->user(User::ROLE_WAITER);
        $table = RestaurantTable::where('status', 'available')->firstOrFail();
        $item = MenuItem::where('availability', 'available')->firstOrFail();

        $this->actingAs($waiter)
            ->post(route('waiter.orders.store'), [
                'customer_name' => 'Test Guest',
                'customer_phone' => '01012345678',
                'guests' => 2,
                'table_id' => $table->id,
            ])
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('draft', $order->status);
        $this->assertSame($waiter->id, $order->waiter_id);

        $this->actingAs($waiter)
            ->post(route('waiter.orders.items.store', $order), [
                'menu_item_id' => $item->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertCount(1, $order->items);
        $this->assertGreaterThan(0, (float) $order->grand_total);

        $this->actingAs($waiter)
            ->post(route('waiter.orders.place', $order))
            ->assertRedirect(route('waiter.orders.kot', $order));

        $order->refresh();
        $this->assertSame('pending', $order->status);
        $this->assertNotNull($order->placed_at);
        $this->assertSame('occupied', $table->fresh()->status);

        $kitchen = $this->user(User::ROLE_KITCHEN);

        $this->actingAs($kitchen)->post(route('kitchen.start', $order))->assertRedirect();
        $this->assertSame('preparing', $order->fresh()->status);

        $this->actingAs($kitchen)->post(route('kitchen.ready', $order))->assertRedirect();
        $this->assertSame('ready', $order->fresh()->status);

        $cashier = $this->user(User::ROLE_CASHIER);

        $this->actingAs($cashier)
            ->post(route('cashier.bills.store', $order))
            ->assertRedirect();

        $bill = Bill::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('open', $bill->status);
        $this->assertSame((string) $order->fresh()->grand_total, (string) $bill->grand_total);

        $this->actingAs($cashier)
            ->post(route('cashier.bills.pay', $bill), [
                'payment_method' => 'cash',
                'amount_received' => $bill->grand_total,
            ])
            ->assertRedirect(route('cashier.bills.receipt', $bill));

        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('available', $table->fresh()->status);
    }

    public function test_waiter_cannot_bill_or_pay(): void
    {
        $waiter = $this->user(User::ROLE_WAITER);
        $bill = Bill::first();

        $this->actingAs($waiter)->get(route('cashier.bills.show', $bill))->assertForbidden();
    }

    public function test_kitchen_cannot_move_a_ready_order_back(): void
    {
        $kitchen = $this->user(User::ROLE_KITCHEN);
        $order = Order::where('status', 'ready')->firstOrFail();

        $this->actingAs($kitchen)->post(route('kitchen.start', $order))->assertSessionHasErrors();
        $this->assertSame('ready', $order->fresh()->status);
    }
}
