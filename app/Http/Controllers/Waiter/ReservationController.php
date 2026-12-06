<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): View
    {
        $query = Reservation::query()->with(['table', 'creator']);

        match ($request->string('date', 'today')->toString()) {
            'tomorrow' => $query->whereDate('reservation_date', now()->addDay()->toDateString()),
            'week' => $query->whereBetween('reservation_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()]),
            'all' => null,
            default => $request->filled('date')
                ? $query->whereDate('reservation_date', $request->date('date'))
                : $query->whereDate('reservation_date', now()->toDateString()),
        };

        $query
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($inner) use ($request) {
                $term = '%'.$request->string('q').'%';
                $inner->where('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term)
                    ->orWhere('reservation_number', 'like', $term);
            }));

        return view('waiter.reservations.index', [
            'reservations' => $query->orderBy('reservation_time')->paginate(20)->withQueryString(),
            'statuses' => Reservation::STATUSES,
            'dateFilter' => $request->string('date', 'today')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('waiter.reservations.form', [
            'reservation' => new Reservation([
                'type' => 'scheduled',
                'guests' => 2,
                'duration_minutes' => 60,
                'special_occasion' => 'none',
                'reservation_date' => now()->toDateString(),
                'reservation_time' => '20:00',
            ]),
            'tables' => RestaurantTable::orderBy('table_number')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $start = $data['type'] === 'immediate'
            ? now()
            : Carbon::parse($data['reservation_date'].' '.$data['reservation_time']);

        $end = $start->copy()->addMinutes((int) $data['duration_minutes']);

        if ($data['type'] === 'scheduled' && $start->isPast()) {
            throw ValidationException::withMessages([
                'reservation_date' => __('app.reservations.past_date'),
            ]);
        }

        $table = $this->resolveTable($data, $start, $end);

        $reservation = Reservation::create([
            'reservation_number' => $this->reservations->nextNumber(),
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
            'status' => 'confirmed',
            'created_by' => $request->user()->id,
        ]);

        if ($data['type'] === 'immediate') {
            return redirect()
                ->route('waiter.orders.create', ['reservation' => $reservation->id])
                ->with('status', __('app.reservations.created', ['number' => $reservation->reservation_number]));
        }

        if ($table) {
            $table->forceFill(['status' => 'reserved'])->save();
        }

        return redirect()
            ->route('waiter.reservations.show', $reservation)
            ->with('status', __('app.reservations.created', ['number' => $reservation->reservation_number]));
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load(['table', 'creator', 'orders']);

        return view('waiter.reservations.show', [
            'reservation' => $reservation,
            'availableTables' => $this->reservations->availableTables(
                $reservation->startsAt() ?? now(),
                $reservation->endsAt() ?? now()->addHour(),
                $reservation->guests,
                null,
                $reservation->id,
            ),
        ]);
    }

    public function edit(Reservation $reservation): View
    {
        return view('waiter.reservations.form', [
            'reservation' => $reservation,
            'tables' => RestaurantTable::orderBy('table_number')->get(),
        ]);
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $this->validated($request);

        $start = $data['type'] === 'immediate'
            ? now()
            : Carbon::parse($data['reservation_date'].' '.$data['reservation_time']);
        $end = $start->copy()->addMinutes((int) $data['duration_minutes']);

        $table = $this->resolveTable($data, $start, $end, $reservation);

        $reservation->update([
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
        ]);

        return redirect()
            ->route('waiter.reservations.show', $reservation)
            ->with('status', __('app.reservations.updated'));
    }

    public function arrive(Reservation $reservation): RedirectResponse
    {
        $reservation->update(['status' => 'arrived']);

        if ($reservation->table) {
            $reservation->table->forceFill(['status' => 'occupied'])->save();
        }

        return redirect()
            ->route('waiter.orders.create', ['reservation' => $reservation->id])
            ->with('status', __('app.reservations.arrived'));
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        $reservation->update(['status' => 'cancelled']);
        $this->releaseTable($reservation);

        return redirect()->route('waiter.reservations.index')->with('status', __('app.reservations.cancelled'));
    }

    public function noShow(Reservation $reservation): RedirectResponse
    {
        $reservation->update(['status' => 'no_show']);
        $this->releaseTable($reservation);

        return redirect()->route('waiter.reservations.index')->with('status', __('app.reservations.no_show'));
    }

    private function releaseTable(Reservation $reservation): void
    {
        $table = $reservation->table;

        if (! $table) {
            return;
        }

        $busy = $table->orders()->whereNotIn('status', ['completed', 'cancelled'])->exists()
            || $table->reservations()->blocking()->whereKeyNot($reservation->id)->exists();

        if (! $busy) {
            $table->forceFill(['status' => 'available'])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveTable(array $data, Carbon $start, Carbon $end, ?Reservation $ignore = null): ?RestaurantTable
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

            if ($this->reservations->hasConflict($table, $start, $end, $ignore?->id)) {
                throw ValidationException::withMessages(['table_id' => __('app.reservations.table_taken')]);
            }

            if ($data['type'] === 'immediate' && $table->status !== 'available') {
                throw ValidationException::withMessages(['table_id' => __('app.errors.table_busy')]);
            }

            return $table;
        }

        $table = $this->reservations->autoAssign($start, $end, (int) $data['guests'], $data['table_type'] ?? null);

        if (! $table) {
            throw ValidationException::withMessages(['table_id' => __('app.reservations.no_tables')]);
        }

        return $table;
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
            'duration_minutes' => ['required', 'integer', Rule::in(Reservation::DURATIONS)],
            'table_type' => ['nullable', Rule::in(RestaurantTable::TYPES)],
            'table_id' => ['nullable', 'exists:tables,id'],
            'special_occasion' => ['nullable', Rule::in(Reservation::OCCASIONS)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
