<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReservationService
{
    /**
     * Tables that can host this party for the given window.
     *
     * @return Collection<int, RestaurantTable>
     */
    public function availableTables(
        CarbonInterface $start,
        CarbonInterface $end,
        int $guests,
        ?string $type = null,
        ?int $ignoreReservationId = null,
    ): Collection {
        $tables = RestaurantTable::query()
            ->where('status', '!=', 'maintenance')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('table_number')
            ->get()
            ->filter(fn (RestaurantTable $table) => $table->fits($guests));

        return $tables->filter(
            fn (RestaurantTable $table) => ! $this->hasConflict($table, $start, $end, $ignoreReservationId)
        )->values();
    }

    /**
     * Whether a table is already booked over the window (scheduled reservations).
     */
    public function hasConflict(
        RestaurantTable $table,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreReservationId = null,
    ): bool {
        $sameDay = Reservation::query()
            ->blocking()
            ->where('table_id', $table->id)
            ->whereDate('reservation_date', $start->toDateString())
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->get();

        foreach ($sameDay as $reservation) {
            $existingStart = $reservation->startsAt();
            $existingEnd = $reservation->endsAt();

            if (! $existingStart || ! $existingEnd) {
                continue;
            }

            if ($existingStart->lt($end) && $existingEnd->gt($start)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Auto-assign the smallest table that fits the party.
     */
    public function autoAssign(CarbonInterface $start, CarbonInterface $end, int $guests, ?string $type = null): ?RestaurantTable
    {
        return $this->availableTables($start, $end, $guests, $type)
            ->sortBy('max_members')
            ->first();
    }

    /**
     * Next reservation number for today.
     */
    public function nextNumber(): string
    {
        return NumberGenerator::next(Reservation::class, 'reservation_number', 'RES');
    }
}
