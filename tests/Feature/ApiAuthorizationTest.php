<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\BillService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every API token belongs to one kind of staff member, and the API keeps them
 * in their own area: a kitchen token cannot touch the money, and a waiter
 * token cannot work the kitchen board.
 */
class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function tokenFor(string $role): string
    {
        $user = User::where('role', $role)->orderBy('id')->firstOrFail();

        return $user->createToken('test')->plainTextToken;
    }

    /**
     * An order waiting at the cashier's desk with a bill raised for it.
     */
    private function openBill(): Bill
    {
        $orders = app(OrderService::class);
        $waiter = User::where('role', User::ROLE_WAITER)->firstOrFail();
        $cashier = User::where('role', User::ROLE_CASHIER)->firstOrFail();
        $item = MenuItem::where('availability', 'available')->firstOrFail();
        $table = \App\Models\RestaurantTable::where('status', 'available')->firstOrFail();

        $order = $orders->create([
            'table_id' => $table->id,
            'customer_name' => 'Bill Guest',
            'customer_phone' => '01012345678',
            'guests' => 2,
        ], $waiter);

        $orders->addItem($order, $item, 1);
        $orders->place($order);
        $order->forceFill(['status' => 'ready', 'ready_at' => now()])->save();

        return app(BillService::class)->generate($order->refresh(), $cashier);
    }

    public function test_a_kitchen_token_cannot_list_or_settle_bills(): void
    {
        $bill = $this->openBill();
        $token = $this->tokenFor(User::ROLE_KITCHEN);

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/bills')->assertForbidden();
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/bills/'.$bill->id)->assertForbidden();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/bills/'.$bill->id.'/payment', ['payment_method' => 'cash'])
            ->assertForbidden();

        $this->assertSame('open', $bill->fresh()->status);
    }

    public function test_a_waiter_token_cannot_reach_the_billing_area(): void
    {
        $token = $this->tokenFor(User::ROLE_WAITER);

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/bills')->assertForbidden();
    }

    public function test_a_cashier_token_can_read_bills(): void
    {
        $token = $this->tokenFor(User::ROLE_CASHIER);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/bills')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_a_kitchen_token_cannot_take_or_change_orders(): void
    {
        $token = $this->tokenFor(User::ROLE_KITCHEN);
        $order = Order::query()->firstOrFail();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/orders', ['customer_name' => 'Walk In', 'guests' => 2])
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/orders/'.$order->id, ['status' => 'cancelled'])
            ->assertForbidden();
    }

    public function test_a_waiter_token_cannot_work_the_kitchen_board(): void
    {
        $token = $this->tokenFor(User::ROLE_WAITER);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/kitchen/orders/pending')
            ->assertForbidden();
    }

    public function test_the_orders_endpoint_cannot_force_a_kitchen_status(): void
    {
        $token = $this->tokenFor(User::ROLE_WAITER);
        $order = Order::query()->where('status', 'pending')->firstOrFail();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/orders/'.$order->id, ['status' => 'ready'])
            ->assertStatus(422);

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_marking_a_bill_paid_through_the_bill_endpoint_records_a_payment(): void
    {
        $token = $this->tokenFor(User::ROLE_CASHIER);
        $bill = $this->openBill();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/bills/'.$bill->id, [
                'payment_method' => 'cash',
                'payment_status' => 'paid',
            ])
            ->assertOk();

        $bill->refresh();
        $this->assertSame('paid', $bill->status);
        $this->assertSame('paid', $bill->payment_status);
        $this->assertNotNull($bill->paid_at);
    }

    public function test_the_api_login_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'admin@restaurant.test',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => 'admin@restaurant.test',
            'password' => 'password',
        ])->assertStatus(429);
    }

    public function test_a_token_stops_working_when_the_account_is_deactivated(): void
    {
        $user = User::where('role', User::ROLE_WAITER)->firstOrFail();
        $token = $user->createToken('test')->plainTextToken;

        $user->forceFill(['is_active' => false])->save();

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/user')->assertForbidden();
    }

    public function test_a_waiter_cannot_change_another_waiters_order(): void
    {
        $order = Order::query()->whereNotNull('waiter_id')->firstOrFail();
        $other = User::where('role', User::ROLE_WAITER)->whereKeyNot($order->waiter_id)->firstOrFail();

        $this->actingAs($other)
            ->post(route('waiter.orders.cancel', $order))
            ->assertForbidden();

        $this->assertNotSame('cancelled', $order->fresh()->status);
    }
}
