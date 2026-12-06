<?php

namespace App\Livewire\Waiter;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('New order')]
class OrderForm extends Component
{
    public ?int $reservation_id = null;

    public string $customer_name = '';

    public string $customer_phone = '';

    public int $guests = 2;

    public ?int $table_id = null;

    public string $notes = '';

    public function mount(?int $reservation = null): void
    {
        $reservation ??= request()->integer('reservation') ?: null;

        if (! $reservation) {
            return;
        }

        $found = Reservation::with('table')->find($reservation);

        if (! $found) {
            return;
        }

        $this->reservation_id = $found->id;
        $this->customer_name = (string) $found->customer_name;
        $this->customer_phone = (string) $found->customer_phone;
        $this->guests = (int) $found->guests;
        $this->table_id = $found->table_id;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'table_id' => ['required', 'exists:tables,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function save(OrderService $orders)
    {
        $data = $this->validate();

        $table = RestaurantTable::findOrFail($data['table_id']);

        if (! $table->fits((int) $data['guests'])) {
            $this->addError('table_id', __('app.reservations.party_too_large', [
                'min' => $table->min_members,
                'max' => $table->max_members,
            ]));

            return null;
        }

        $data['reservation_id'] = $this->reservation_id;

        $order = $orders->create($data, auth()->user());

        session()->flash('status', __('app.orders.created', ['number' => $order->order_number]));

        return $this->redirectRoute('waiter.orders.show', ['order' => $order], navigate: true);
    }

    public function render()
    {
        return view('livewire.waiter.order-form', [
            'tables' => RestaurantTable::query()
                ->whereIn('status', ['available', 'reserved'])
                ->orderBy('table_number')
                ->get(),
            'reservation' => $this->reservation_id ? Reservation::find($this->reservation_id) : null,
        ]);
    }
}
