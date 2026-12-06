<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(private readonly QrCodeService $qr) {}

    public function index(Request $request): View
    {
        $tables = RestaurantTable::query()
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('table_number')
            ->get();

        return view('admin.tables.index', [
            'tables' => $tables,
            'statuses' => RestaurantTable::STATUSES,
            'types' => RestaurantTable::TYPES,
        ]);
    }

    public function create(): View
    {
        return view('admin.tables.form', [
            'table' => new RestaurantTable([
                'type' => 'public',
                'min_members' => 1,
                'max_members' => 4,
                'status' => 'available',
            ]),
            'statuses' => RestaurantTable::STATUSES,
            'types' => RestaurantTable::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $table = RestaurantTable::create($this->validated($request));
        $table->ensureQrToken();

        return redirect()->route('admin.tables.index')->with('status', __('app.common.created_success'));
    }

    public function edit(RestaurantTable $table): View
    {
        return view('admin.tables.form', [
            'table' => $table,
            'statuses' => RestaurantTable::STATUSES,
            'types' => RestaurantTable::TYPES,
        ]);
    }

    public function update(Request $request, RestaurantTable $table): RedirectResponse
    {
        $table->update($this->validated($request, $table));

        return redirect()->route('admin.tables.index')->with('status', __('app.common.updated_success'));
    }

    public function destroy(RestaurantTable $table): RedirectResponse
    {
        if ($table->orders()->exists() || $table->reservations()->exists()) {
            return back()->withErrors(['table' => __('app.tables.cannot_delete_active')]);
        }

        $table->delete();

        return redirect()->route('admin.tables.index')->with('status', __('app.common.deleted_success'));
    }

    public function qr(RestaurantTable $table): View
    {
        $table->ensureQrToken();

        return view('admin.tables.qr', [
            'table' => $table,
            'svg' => $this->qr->svg($table, 260),
            'url' => $table->qrUrl(),
        ]);
    }

    public function qrPng(RestaurantTable $table): Response
    {
        return response($this->qr->png($table, 1000), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="table-'.$table->table_number.'-qr.png"',
        ]);
    }

    public function regenerate(RestaurantTable $table): RedirectResponse
    {
        $table->forceFill(['qr_token' => Str::random(32)])->save();

        return back()->with('status', __('app.tables.qr_regenerated'));
    }

    public function qrSheet(): View
    {
        $tables = RestaurantTable::orderBy('table_number')->get();

        return view('admin.tables.qr-sheet', [
            'tables' => $tables,
            'codes' => $tables->mapWithKeys(fn (RestaurantTable $table) => [$table->id => $this->qr->svg($table, 200)]),
        ]);
    }

    public function generateMissingTokens(): RedirectResponse
    {
        $count = 0;

        foreach (RestaurantTable::whereNull('qr_token')->get() as $table) {
            $table->ensureQrToken();
            $count++;
        }

        return back()->with('status', __('app.tables.qr_bulk_done', ['count' => $count]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?RestaurantTable $table = null): array
    {
        return $request->validate([
            'table_number' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('tables', 'table_number')->ignore($table?->id),
            ],
            'type' => ['required', Rule::in(RestaurantTable::TYPES)],
            'min_members' => ['required', 'integer', 'min:1', 'max:50'],
            'max_members' => ['required', 'integer', 'min:1', 'max:50', 'gte:min_members'],
            'location' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(RestaurantTable::STATUSES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
