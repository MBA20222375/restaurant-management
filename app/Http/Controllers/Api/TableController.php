<?php

namespace App\Http\Controllers\Api;

use App\Models\RestaurantTable;
use App\Services\QrCodeService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TableController extends ApiController
{
    public function __construct(
        private readonly QrCodeService $qr,
        private readonly ReservationService $reservations,
    ) {}

    public function index(): JsonResponse
    {
        return $this->ok(RestaurantTable::orderBy('table_number')->get()->map(fn ($table) => $this->payload($table)));
    }

    public function available(): JsonResponse
    {
        return $this->ok(RestaurantTable::available()->orderBy('table_number')->get()->map(fn ($table) => $this->payload($table)));
    }

    public function byType(string $type): JsonResponse
    {
        if (! in_array($type, RestaurantTable::TYPES, true)) {
            return $this->fail(__('app.errors.not_found'), [], 404);
        }

        return $this->ok(RestaurantTable::where('type', $type)->orderBy('table_number')->get()->map(fn ($table) => $this->payload($table)));
    }

    public function show(RestaurantTable $table): JsonResponse
    {
        return $this->ok($this->payload($table));
    }

    public function qrcode(RestaurantTable $table): JsonResponse
    {
        $table->ensureQrToken();

        return $this->ok([
            'table_number' => $table->table_number,
            'token' => $table->qr_token,
            'url' => $table->qrUrl(),
            'png_url' => route('admin.tables.qr.png', $table),
            'svg' => $this->qr->svg($table, 300),
        ]);
    }

    public function checkAvailability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'in:60,90,120'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'type' => ['nullable', Rule::in(RestaurantTable::TYPES)],
        ]);

        $start = Carbon::parse($data['date'].' '.$data['time']);
        $end = $start->copy()->addMinutes($data['duration_minutes'] ?? 60);

        $tables = $this->reservations->availableTables($start, $end, (int) $data['guests'], $data['type'] ?? null);

        return $this->ok([
            'available' => $tables->isNotEmpty(),
            'tables' => $tables->map(fn (RestaurantTable $table) => $this->payload($table)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $table = RestaurantTable::create($this->validated($request));
        $table->ensureQrToken();

        return $this->ok($this->payload($table), __('app.common.created_success'), 201);
    }

    public function update(Request $request, RestaurantTable $table): JsonResponse
    {
        $table->update($this->validated($request, $table));

        return $this->ok($this->payload($table), __('app.common.updated_success'));
    }

    public function destroy(RestaurantTable $table): JsonResponse
    {
        if ($table->orders()->exists() || $table->reservations()->exists()) {
            return $this->fail(__('app.tables.cannot_delete_active'), [], 422);
        }

        $table->delete();

        return $this->ok(null, __('app.common.deleted_success'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RestaurantTable $table): array
    {
        return [
            'id' => $table->id,
            'table_number' => $table->table_number,
            'type' => $table->type,
            'min_members' => $table->min_members,
            'max_members' => $table->max_members,
            'location' => $table->location,
            'status' => $table->status,
            'qr_url' => $table->qr_token ? $table->qrUrl() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?RestaurantTable $table = null): array
    {
        return $request->validate([
            'table_number' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('tables', 'table_number')->ignore($table?->id)],
            'type' => ['required', Rule::in(RestaurantTable::TYPES)],
            'min_members' => ['required', 'integer', 'min:1', 'max:50'],
            'max_members' => ['required', 'integer', 'min:1', 'max:50', 'gte:min_members'],
            'location' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(RestaurantTable::STATUSES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
