<?php

namespace Tests\Feature;

use App\Livewire\Admin\MenuItems;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\Staff;
use App\Livewire\Admin\TableBoard;
use App\Livewire\Cashier\Bills;
use App\Livewire\KitchenBoard;
use App\Livewire\Waiter\OrderPanel;
use App\Livewire\Waiter\Reservations;
use App\Models\Bill;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireComponentsTest extends TestCase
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

    public function test_kitchen_board_moves_an_order_from_pending_to_preparing(): void
    {
        $order = Order::query()->firstOrFail();
        $order->forceFill(['status' => 'pending', 'preparing_at' => null])->save();

        Livewire::actingAs($this->user(User::ROLE_KITCHEN))
            ->test(KitchenBoard::class)
            ->call('start', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('preparing', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->preparing_at);
    }

    public function test_kitchen_board_marks_a_preparing_order_ready(): void
    {
        $order = Order::query()->firstOrFail();
        $order->forceFill(['status' => 'preparing', 'ready_at' => null])->save();

        Livewire::actingAs($this->user(User::ROLE_KITCHEN))
            ->test(KitchenBoard::class)
            ->call('ready', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('ready', $order->fresh()->status);
    }

    public function test_order_panel_adds_an_item_and_places_the_order(): void
    {
        $order = Order::query()->firstOrFail();
        $order->forceFill(['status' => 'draft'])->save();
        $order->items()->delete();

        $item = MenuItem::where('availability', 'available')->firstOrFail();

        $component = Livewire::actingAs($this->user(User::ROLE_WAITER))
            ->test(OrderPanel::class, ['order' => $order])
            ->call('addItem', $item->id)
            ->assertHasNoErrors();

        $this->assertSame(1, $order->fresh()->items()->count());

        $component->call('place')->assertHasNoErrors();

        $this->assertContains($order->fresh()->status, ['pending', 'placed', 'preparing']);
    }

    public function test_menu_items_component_creates_an_item(): void
    {
        Storage::fake('public');

        $subcategory = Subcategory::query()->firstOrFail();

        Livewire::actingAs($this->user(User::ROLE_ADMIN))
            ->test(MenuItems::class)
            ->call('openCreate')
            ->set('subcategory_id', $subcategory->id)
            ->set('name', 'Livewire Test Dish')
            ->set('price', '42.50')
            ->set('prep_time_minutes', 12)
            ->set('availability', 'available')
            ->set('image', UploadedFile::fake()->image('dish.png', 800, 600))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('menu_items', ['name' => 'Livewire Test Dish', 'price' => 42.50]);
    }

    public function test_table_board_creates_a_table_with_a_qr_token(): void
    {
        Livewire::actingAs($this->user(User::ROLE_ADMIN))
            ->test(TableBoard::class)
            ->call('openCreate')
            ->set('table_number', 'T99')
            ->set('type', 'public')
            ->set('min_members', 1)
            ->set('max_members', 4)
            ->set('status', 'available')
            ->call('save')
            ->assertHasNoErrors();

        $table = RestaurantTable::where('table_number', 'T99')->firstOrFail();
        $this->assertNotEmpty($table->qr_token);
    }

    public function test_reservations_component_creates_a_scheduled_reservation(): void
    {
        Livewire::actingAs($this->user(User::ROLE_WAITER))
            ->test(Reservations::class)
            ->call('openCreate')
            ->set('customer_name', 'Livewire Guest')
            ->set('customer_phone', '01012345678')
            ->set('guests', 2)
            ->set('type', 'scheduled')
            ->set('reservation_date', now()->addDay()->toDateString())
            ->set('reservation_time', '20:00')
            ->set('duration_minutes', 90)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('reservations', ['customer_name' => 'Livewire Guest', 'guests' => 2]);
        $this->assertNotNull(Reservation::where('customer_name', 'Livewire Guest')->first()->table_id);
    }

    public function test_bills_component_records_a_card_payment(): void
    {
        $bill = Bill::where('status', 'open')->first();

        if (! $bill) {
            $order = Order::query()
                ->whereDoesntHave('bill')
                ->whereIn('status', Order::BILLABLE_STATUSES)
                ->first()
                ?? Order::query()->whereDoesntHave('bill')->firstOrFail();

            $bill = app(\App\Services\BillService::class)->generate($order, $this->user(User::ROLE_CASHIER));
        }

        $this->assertSame('open', $bill->fresh()->status);

        Livewire::actingAs($this->user(User::ROLE_CASHIER))
            ->test(Bills::class)
            ->call('openPay', $bill->id)
            ->set('payment_method', 'card')
            ->call('pay')
            ->assertHasNoErrors()
            ->assertRedirect(route('cashier.bills.receipt', $bill->id));

        $this->assertSame('paid', $bill->fresh()->status);
    }

    public function test_staff_component_creates_a_staff_account(): void
    {
        Livewire::actingAs($this->user(User::ROLE_ADMIN))
            ->test(Staff::class)
            ->call('openCreate')
            ->set('name', 'Livewire Waiter')
            ->set('email', 'livewire.waiter@restaurant.test')
            ->set('formRole', User::ROLE_WAITER)
            ->set('password', 'secret-password')
            ->set('password_confirmation', 'secret-password')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'livewire.waiter@restaurant.test', 'role' => User::ROLE_WAITER]);
    }

    public function test_reports_component_renders_every_tab(): void
    {
        $component = Livewire::actingAs($this->user(User::ROLE_ADMIN))->test(Reports::class)->assertOk();

        foreach (['daily', 'monthly', 'popular', 'tables', 'offers'] as $tab) {
            $component->call('setTab', $tab)->assertOk()->assertSet('tab', $tab);
        }
    }
}
