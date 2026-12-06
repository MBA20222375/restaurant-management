<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Models\WaiterCall;
use App\Services\BillService;
use App\Services\OrderService;
use App\Services\ReservationService;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Builds a realistic two week trading history so every dashboard, report and
 * kitchen screen has something to show after a fresh install.
 */
class DemoSalesSeeder extends Seeder
{
    private Collection $waiters;
    private ?User $cashier = null;
    private Collection $items;
    private Collection $tables;
    private array $customers = [
        ['Ahmed Samir', '01011223344'],
        ['Nour Ibrahim', '01022334455'],
        ['Sara Mostafa', '01033445566'],
        ['Omar Khaled', '01044556677'],
        ['Dina Fouad', '01055667788'],
        ['Mahmoud Adel', '01066778899'],
        ['Rana Tarek', '01077889900'],
        ['Khaled Nabil', '01088990011'],
    ];

    public function run(OrderService $orders, BillService $bills, ReservationService $reservations): void
    {
        mt_srand(20261206);

        $this->waiters = User::where('role', User::ROLE_WAITER)->get();
        $this->cashier = User::where('role', User::ROLE_CASHIER)->first();
        $this->items = MenuItem::where('availability', 'available')->get();
        $this->tables = RestaurantTable::where('status', '!=', 'maintenance')->get();

        // Paid sales from the last two weeks, including a couple earlier today.
        for ($daysAgo = 13; $daysAgo >= 1; $daysAgo--) {
            $day = now()->copy()->subDays($daysAgo)->startOfDay();

            for ($n = 0; $n < mt_rand(2, 4); $n++) {
                $this->recordPaidOrder($day->copy()->setTime(mt_rand(12, 21), mt_rand(0, 59)), $orders, $bills);
            }
        }

        foreach ([210, 95] as $minutesAgo) {
            $this->recordPaidOrder(now()->copy()->subMinutes($minutesAgo), $orders, $bills);
        }

        // Orders that are still in the pipeline right now.
        $live = [
            ['T03', 'pending', 12, 'Ahmed Samir', '01011223344', 3],
            ['T05', 'preparing', 24, 'Sara Mostafa', '01033445566', 4],
            ['T01', 'ready', 38, 'Omar Khaled', '01044556677', 2],
            ['T06', 'served', 55, 'Dina Fouad', '01055667788', 5],
        ];

        foreach ($live as [$tableNumber, $status, $minutesAgo, $customerName, $phone, $guests]) {
            $table = RestaurantTable::where('table_number', $tableNumber)->first();

            if (! $table) {
                continue;
            }

            $placedAt = now()->copy()->subMinutes($minutesAgo);

            $order = $orders->create([
                'table_id' => $table->id,
                'customer_name' => $customerName,
                'customer_phone' => $phone,
                'guests' => $guests,
            ], $this->waiters->random());

            foreach ($this->items->random(mt_rand(2, 3)) as $item) {
                $orders->addItem($order, $item, mt_rand(1, 2));
            }

            $orders->recalculate($order);

            $order->forceFill([
                'status' => $status,
                'placed_at' => $placedAt,
                'preparing_at' => in_array($status, ['preparing', 'ready', 'served'], true) ? $placedAt->copy()->addMinutes(5) : null,
                'ready_at' => in_array($status, ['ready', 'served'], true) ? $placedAt->copy()->addMinutes(17) : null,
                'served_at' => $status === 'served' ? $placedAt->copy()->addMinutes(22) : null,
                'created_at' => $placedAt->copy()->subMinutes(3),
                'updated_at' => now(),
            ])->save();

            $table->forceFill(['status' => 'occupied'])->save();
        }

        // Reservations for today and tomorrow.
        $tomorrow = now()->copy()->addDay();

        $reservationRows = [
            [
                'customer_name' => 'Nour Ibrahim',
                'customer_phone' => '01022334455',
                'guests' => 4,
                'type' => 'scheduled',
                'reservation_date' => now()->toDateString(),
                'reservation_time' => '20:00',
                'duration_minutes' => 90,
                'table_number' => 'T07',
                'special_occasion' => 'birthday',
                'notes' => 'Bring the cake after the main course',
                'status' => 'confirmed',
                'waiter' => $this->waiters->first(),
            ],
            [
                'customer_name' => 'Mahmoud Adel',
                'customer_phone' => '01066778899',
                'guests' => 6,
                'type' => 'scheduled',
                'reservation_date' => $tomorrow->toDateString(),
                'reservation_time' => '21:00',
                'duration_minutes' => 120,
                'table_number' => 'VIP-1',
                'special_occasion' => 'business',
                'notes' => null,
                'status' => 'confirmed',
                'waiter' => $this->waiters->last(),
            ],
            [
                'customer_name' => 'Rana Tarek',
                'customer_phone' => '01077889900',
                'guests' => 2,
                'type' => 'immediate',
                'reservation_date' => now()->toDateString(),
                'reservation_time' => now()->subHour()->format('H:i'),
                'duration_minutes' => 60,
                'table_number' => 'T02',
                'special_occasion' => 'none',
                'notes' => 'Walk-in, seated straight away',
                'status' => 'arrived',
                'waiter' => $this->waiters->first(),
            ],
        ];

        foreach ($reservationRows as $row) {
            $exists = Reservation::where('customer_name', $row['customer_name'])
                ->whereDate('reservation_date', $row['reservation_date'])
                ->exists();

            if ($exists) {
                continue;
            }

            Reservation::create([
                'reservation_number' => $reservations->nextNumber(),
                'customer_name' => $row['customer_name'],
                'customer_phone' => $row['customer_phone'],
                'guests' => $row['guests'],
                'type' => $row['type'],
                'reservation_date' => $row['reservation_date'],
                'reservation_time' => $row['reservation_time'],
                'duration_minutes' => $row['duration_minutes'],
                'table_id' => RestaurantTable::where('table_number', $row['table_number'])->value('id'),
                'special_occasion' => $row['special_occasion'],
                'notes' => $row['notes'],
                'status' => $row['status'],
                'created_by' => $row['waiter']->id,
            ]);
        }

        // One guest pressed "call waiter" on the QR menu.
        WaiterCall::firstOrCreate([
            'table_id' => RestaurantTable::where('table_number', 'T04')->value('id'),
            'status' => 'open',
        ], ['note' => 'Guest asking for the bill']);
    }

    /**
     * A finished, paid and closed order placed at the given moment.
     */
    private function recordPaidOrder(CarbonInterface $placedAt, OrderService $orders, BillService $bills): void
    {
        $customer = $this->customers[array_rand($this->customers)];
        $table = $this->tables->random();

        $order = $orders->create([
            'table_id' => $table->id,
            'customer_name' => $customer[0],
            'customer_phone' => $customer[1],
            'guests' => mt_rand($table->min_members, $table->max_members),
        ], $this->waiters->random());

        foreach ($this->items->random(mt_rand(2, 4)) as $item) {
            $orders->addItem($order, $item, mt_rand(1, 2));
        }

        $orders->recalculate($order);

        $order->forceFill([
            'status' => 'served',
            'placed_at' => $placedAt,
            'preparing_at' => $placedAt->copy()->addMinutes(4),
            'ready_at' => $placedAt->copy()->addMinutes(18),
            'served_at' => $placedAt->copy()->addMinutes(23),
            'created_at' => $placedAt->copy()->subMinutes(4),
            'updated_at' => $placedAt->copy()->addMinutes(23),
        ])->save();

        $bill = $bills->generate($order, $this->cashier);
        $method = ['cash', 'cash', 'card', 'upi'][array_rand([0, 1, 2, 3])];
        $bills->pay($bill, $method, $method === 'cash' ? (float) $bill->grand_total + 50 : null);

        $paidAt = $placedAt->copy()->addMinutes(mt_rand(40, 70));

        $bill->forceFill([
            'generated_at' => $paidAt->copy()->subMinutes(6),
            'paid_at' => $paidAt,
            'created_at' => $paidAt->copy()->subMinutes(6),
            'updated_at' => $paidAt,
        ])->save();

        $order->forceFill([
            'status' => 'completed',
            'completed_at' => $paidAt,
        ])->save();

        $table->forceFill(['status' => 'available'])->save();
    }
}
