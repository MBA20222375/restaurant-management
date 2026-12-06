<?php

namespace App\Http\Controllers\Api;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends ApiController
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): JsonResponse
    {
        $reservations = Reservation::query()
            ->with('table')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('reservation_date', $request->date('date')))
            ->orderByDesc('reservation_date')
            ->orderBy('reservation_time')
            ->paginate(20);

        return $this->ok($reservations);
    }

    public function byDate(string $date): JsonResponse
    {
        $reservations = Reservation::query()
            ->with('table')
            ->whereDate('reservation_date', $date)
            ->orderBy('reservation_time')
            ->get();

        return $this->ok($reservations->map(fn (Reservation $reservation) => $this->payload($reservation)));
    }

    public function show(Reservation $reservation): JsonResponse
    {
        return $this->ok($this->payload($reservation->load(['table', 'orders'])));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $start = $data['type'] === 'immediate'
            ? now()
            : Carbon::parse($data['reservation_date'].' '.$data['reservation_time']);
        $end = $start->copy()->addMinutes((int) ($data['duration_minutes'] ?? 60));

        $table = ! empty($data['table_id'])
            ? RestaurantTable::find($data['table_id'])
            : $this->reservations->autoAssign($start, $end, (int) $data['guests'], $data['table_type'] ?? null);

        if (! $table) {
            return $this->fail(__('app.reservations.no_tables'), [], 422);
        }

        if (! $table->fits((int) $data['guests'])) {
            return $this->fail(__('app.reservations.party_too_large', ['min' => $table->min_members, 'max' => $table->max_members]), [], 422);
        }

        if ($this->reservations->hasConflict($table, $start, $end)) {
            return $this->fail(__('app.reservations.table_taken'), [], 422);
        }

        $reservation = Reservation::create([
            'reservation_number' => $this->reservations->nextNumber(),
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'guests' => $data['guests'],
            'type' => $data['type'],
            'reservation_date' => $data['type'] === 'immediate' ? now()->toDateString() : $data['reservation_date'],
            'reservation_time' => $data['type'] === 'immediate' ? now()->format('H:i') : $data['reservation_time'],
            'duration_minutes' => $data['duration_minutes'] ?? 60,
            'table_id' => $table->id,
            'special_occasion' => $data['special_occasion'] ?? 'none',
            'notes' => $data['notes'] ?? null,
            'status' => 'confirmed',
            'created_by' => $request->user()->id,
        ]);

        if ($data['type'] === 'scheduled') {
            $table->forceFill(['status' => 'reserved'])->save();
        }

        return $this->ok($this->payload($reservation->load('table')), __('app.reservations.created', ['number' => $reservation->reservation_number]), 201);
    }

    public function update(Request $request, Reservation $reservation): JsonResponse
    {
        $data = $this->validated($request);

        $reservation->update([
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'guests' => $data['guests'],
            'type' => $data['type'],
            'reservation_date' => $data['reservation_date'] ?? $reservation->reservation_date,
            'reservation_time' => $data['reservation_time'] ?? $reservation->reservation_time,
            'duration_minutes' => $data['duration_minutes'] ?? $reservation->duration_minutes,
            'table_id' => $data['table_id'] ?? $reservation->table_id,
            'special_occasion' => $data['special_occasion'] ?? $reservation->special_occasion,
            'notes' => $data['notes'] ?? $reservation->notes,
        ]);

        return $this->ok($this->payload($reservation->refresh()->load('table')), __('app.reservations.updated'));
    }

    public function destroy(Reservation $reservation): JsonResponse
    {
        $reservation->update(['status' => 'cancelled']);

        return $this->ok(null, __('app.reservations.cancelled'));
    }

    public function arrive(Reservation $reservation): JsonResponse
    {
        $reservation->update(['status' => 'arrived']);
        $reservation->table?->forceFill(['status' => 'occupied'])->save();

        return $this->ok($this->payload($reservation->refresh()), __('app.reservations.arrived'));
    }

    public function cancel(Reservation $reservation): JsonResponse
    {
        $reservation->update(['status' => 'cancelled']);

        return $this->ok($this->payload($reservation->refresh()), __('app.reservations.cancelled'));
    }

    public function noShow(Reservation $reservation): JsonResponse
    {
        $reservation->update(['status' => 'no_show']);

        return $this->ok($this->payload($reservation->refresh()), __('app.reservations.no_show'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'reservation_number' => $reservation->reservation_number,
            'customer_name' => $reservation->customer_name,
            'customer_phone' => $reservation->customer_phone,
            'guests' => $reservation->guests,
            'type' => $reservation->type,
            'reservation_date' => $reservation->reservation_date?->toDateString(),
            'reservation_time' => $reservation->reservation_time,
            'duration_minutes' => $reservation->duration_minutes,
            'status' => $reservation->status,
            'special_occasion' => $reservation->special_occasion,
            'notes' => $reservation->notes,
            'table' => $reservation->table?->only(['id', 'table_number', 'type']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'type' => ['required', Rule::in(['immediate', 'scheduled'])],
            'reservation_date' => ['nullable', 'required_if:type,scheduled', 'date'],
            'reservation_time' => ['nullable', 'required_if:type,scheduled', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', Rule::in(Reservation::DURATIONS)],
            'table_type' => ['nullable', Rule::in(RestaurantTable::TYPES)],
            'table_id' => ['nullable', 'exists:tables,id'],
            'special_occasion' => ['nullable', Rule::in(Reservation::OCCASIONS)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
