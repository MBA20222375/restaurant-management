<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\Section;
use App\Models\WaiterCall;
use App\Services\OfferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(private readonly OfferService $offers) {}

    public function show(string $tableNumber, string $token): View
    {
        $table = RestaurantTable::query()
            ->where('table_number', $tableNumber)
            ->where('qr_token', $token)
            ->first();

        abort_if($table === null, 404, __('app.public.invalid_qr'));

        $sections = Section::query()
            ->active()
            ->with(['categories' => fn ($q) => $q->where('is_active', true)->with([
                'subcategories' => fn ($s) => $s->where('is_active', true)->with('menuItems'),
            ])])
            ->orderBy('display_order')
            ->get();

        $items = $sections->flatMap(fn (Section $section) => $section->categories
            ->flatMap(fn ($category) => $category->subcategories->flatMap->menuItems));

        return view('public.table', [
            'table' => $table,
            'sections' => $sections,
            'prices' => $this->offers->priceMap($items->values()),
        ]);
    }

    public function callWaiter(Request $request, string $tableNumber, string $token): RedirectResponse
    {
        $table = RestaurantTable::query()
            ->where('table_number', $tableNumber)
            ->where('qr_token', $token)
            ->first();

        abort_if($table === null, 404, __('app.public.invalid_qr'));

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $open = WaiterCall::where('table_id', $table->id)->where('status', 'open')->exists();

        if (! $open) {
            WaiterCall::create([
                'table_id' => $table->id,
                'note' => $data['note'] ?? null,
                'status' => 'open',
            ]);
        }

        return back()->with('status', __('app.public.call_sent'));
    }
}
