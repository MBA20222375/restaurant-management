<?php

namespace App\Livewire\Waiter;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Reservations')]
class Reservations extends Component
{
    public string $date = '';

    public string $status = '';

    public string $q = '';

    public string $notice = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $customer_name = '';

    public string $customer_phone = '';

    public int $guests = 2;

    public string $type = 'scheduled';

    public string $reservation_date = '';

    public string $reservation_time = '20:00';

    public int $duration_minutes = 60;

    public string $table_type = '';

    public ?int $table_id = null;

    public string $special_occasion = 'none';

    public string $notes = '';

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->reservation_date = $this->date;
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->customer_name = '';
        $this->customer_phone = '';
        $this->guests = 2;
        $this->type = 'scheduled';
        $this->reservation_date = $this->date ?: now()->toDateString();
        $this->reservation_time = '20:00';
        $this->duration_minutes = 60;
        $this->table_type = '';
        $this->table_id = null;
        $this->special_occasion = 'none';
        $this->notes = '';
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $reservation = Reservation::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $reservation->id;
        $this->customer_name = $reservation->customer_name;
        $this->customer_phone = $reservation->customer_phone;
        $this->guests = $reservation->guests;
        $this->type = $reservation->type;
        $this->reservation_date = $reservation->reservation_date?->toDateString() ?? now()->toDateString();
        $this->reservation_time = substr((string) $reservation->reservation_time, 0, 5);
        $this->duration_minutes = $reservation->duration_minutes;
        $this->table_id = $reservation->table_id;
        $this->special_occasion = $reservation->special_occasion ?: 'none';
        $this->notes = (string) $reservation->notes;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function save(ReservationService $service): void
    {
        $data = $this->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'type' => ['required', Rule::in(['immediate', 'scheduled'])],
            'reservation_date' => ['nullable', 'required_if:type,scheduled', 'date'],
            'reservation_time' => ['nullable', 'required_if:type,scheduled', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', Rule::in(Reservation::DURATIONS)],
            'table_type' => ['nullable', Rule::in(RestaurantTable::TYPES)],
            'table_id' => ['nullable', 'exists:tables,id'],
            'special_occasion' => ['nullable', Rule::in(Reservation::OCCASIONS)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $start = $data['type'] === 'immediate'
            ? now()
            : Carbon::parse($data['reservation_date'].' '.$data['reservation_time']);
        $end = $start->copy()->addMinutes((int) $data['duration_minutes']);

        if ($data['type'] === 'scheduled' && $start->isPast()) {
            throw ValidationException::withMessages(['reservation_date' => __('app.reservations.past_date')]);
        }

        $ignore = $this->editingId ? Reservation::find($this->editingId) : null;
        $table = $this->resolveTable($data, $start, $end, $service, $ignore);

        $payload = [
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'guests' => $data['guests'],
            'type' => $data['type'],
            'reservation_date' => $data['type'] === 'immediate' ? now()->toDateString() : $data['reservation_date'],
            'reservation_time' => $data['type'] === 'immediate' ? now()->format('H:i') : $data['reservation_time'],
            'duration_minutes' => $data['duration_minutes'],
            'table_id' => $table?->id,
            'special_occasion' => $data['special_occasion'] ?? 'none',
            'notes' => $data['notes'] ?? null,
        ];

        if ($ignore) {
            $ignore->update($payload);
            $this->notice = __('app.reservations.updated');
            $this->showForm = false;

            return;
        }

        $reservation = Reservation::create($payload + [
            'reservation_number' => $service->nextNumber(),
            'status' => 'confirmed',
            'created_by' => auth()->id(),
        ]);

        if ($data['type'] === 'immediate') {
            $this->redirectRoute('waiter.orders.create', ['reservation' => $reservation->id], navigate: true);

            return;
        }

        if ($table) {
            $table->forceFill(['status' => 'reserved'])->save();
        }

        $this->notice = __('app.reservations.created', ['number' => $reservation->reservation_number]);
        $this->showForm = false;
    }

    public function arrive(int $id): void
    {
        $reservation = Reservation::findOrFail($id);
        $reservation->update(['status' => 'arrived']);

        if ($reservation->table) {
            $reservation->table->forceFill(['status' => 'occupied'])->save();
        }

        $this->redirectRoute('waiter.orders.create', ['reservation' => $reservation->id], navigate: true);
    }

    public function cancel(int $id): void
    {
        $reservation = Reservation::findOrFail($id);
        $reservation->update(['status' => 'cancelled']);
        $this->releaseTable($reservation);
        $this->notice = __('app.reservations.cancelled');
    }

    public function noShow(int $id): void
    {
        $reservation = Reservation::findOrFail($id);
        $reservation->update(['status' => 'no_show']);
        $this->releaseTable($reservation);
        $this->notice = __('app.reservations.no_show');
    }

    private function releaseTable(Reservation $reservation): void
    {
        $table = $reservation->table;

        if (! $table) {
            return;
        }

        $busy = $table->orders()->whereNotIn('status', ['completed', 'cancelled'])->exists()
            || $table->reservations()->whereIn('status', ['confirmed', 'arrived'])->whereKeyNot($reservation->id)->exists();

        if (! $busy) {
            $table->forceFill(['status' => 'available'])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveTable(array $data, Carbon $start, Carbon $end, ReservationService $service, ?Reservation $ignore = null): ?RestaurantTable
    {
        if (! empty($data['table_id'])) {
            $table = RestaurantTable::findOrFail($data['table_id']);

            if (! $table->fits((int) $data['guests'])) {
                throw ValidationException::withMessages([
                    'table_id' => __('app.reservations.party_too_large', ['min' => $table->min_members, 'max' => $table->max_members]),
                ]);
            }

            if ($data['type'] === 'scheduled' && $table->type === 'private' && $start->isToday() && $start->isPast()) {
                throw ValidationException::withMessages(['table_id' => __('app.reservations.private_advance_only')]);
            }

            if ($service->hasConflict($table, $start, $end, $ignore?->id)) {
                throw ValidationException::withMessages(['table_id' => __('app.reservations.table_taken')]);
            }

            if ($data['type'] === 'immediate' && $table->status !== 'available') {
                throw ValidationException::withMessages(['table_id' => __('app.errors.table_busy')]);
            }

            return $table;
        }

        $table = $service->autoAssign($start, $end, (int) $data['guests'], $data['table_type'] ?: null);

        if (! $table) {
            throw ValidationException::withMessages(['table_id' => __('app.reservations.no_tables')]);
        }

        return $table;
    }

    public function render()
    {
        $reservations = Reservation::query()
            ->with(['table', 'creator'])
            ->when($this->date !== '', fn ($q) => $q->whereDate('reservation_date', $this->date))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->q !== '', fn ($q) => $q->where(function ($inner) {
                $term = '%'.$this->q.'%';
                $inner->where('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term)
                    ->orWhere('reservation_number', 'like', $term);
            }))
            ->orderBy('reservation_time')
            ->limit(100)
            ->get();

        return view('livewire.waiter.reservations', [
            'reservations' => $reservations,
            'tables' => RestaurantTable::orderBy('table_number')->get(),
            'statuses' => Reservation::STATUSES,
            'occasions' => Reservation::OCCASIONS,
            'durations' => Reservation::DURATIONS,
            'types' => RestaurantTable::TYPES,
        ]);
    }
}
