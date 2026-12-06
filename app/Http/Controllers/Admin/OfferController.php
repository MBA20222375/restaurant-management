<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(Request $request): View
    {
        $offers = Offer::query()
            ->withCount('menuItems')
            ->when($request->filled('status'), function ($query) use ($request) {
                match ($request->string('status')->toString()) {
                    'active' => $query->where('is_active', true)->whereDate('end_date', '>=', now()->toDateString()),
                    'inactive' => $query->where('is_active', false),
                    'expired' => $query->whereDate('end_date', '<', now()->toDateString()),
                    default => $query,
                };
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.offers.index', ['offers' => $offers]);
    }

    public function create(): View
    {
        return view('admin.offers.form', [
            'offer' => new Offer([
                'discount_type' => 'percentage',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
                'is_active' => true,
                'display_on_menu' => true,
            ]),
            'items' => MenuItem::with('subcategory.category')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $items = $data['items'];
        unset($data['items']);

        $offer = Offer::create($data);
        $offer->menuItems()->sync($items);

        return redirect()->route('admin.offers.index')->with('status', __('app.common.created_success'));
    }

    public function edit(Offer $offer): View
    {
        return view('admin.offers.form', [
            'offer' => $offer->load('menuItems'),
            'items' => MenuItem::with('subcategory.category')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Offer $offer): RedirectResponse
    {
        $data = $this->validated($request);
        $items = $data['items'];
        unset($data['items']);

        $offer->update($data);
        $offer->menuItems()->sync($items);

        return redirect()->route('admin.offers.index')->with('status', __('app.common.updated_success'));
    }

    public function destroy(Offer $offer): RedirectResponse
    {
        $offer->delete();

        return redirect()->route('admin.offers.index')->with('status', __('app.common.deleted_success'));
    }

    public function toggle(Offer $offer): RedirectResponse
    {
        $offer->update(['is_active' => ! $offer->is_active]);

        return back()->with('status', __('app.offers.toggled'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['required', Rule::in(Offer::DISCOUNT_TYPES)],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'between:1,7'],
            'is_active' => ['nullable', 'boolean'],
            'display_on_menu' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'exists:menu_items,id'],
        ], [
            'end_date.after_or_equal' => __('app.offers.date_error'),
            'items.required' => __('app.offers.select_items_error'),
            'items.min' => __('app.offers.select_items_error'),
        ]);

        if ($data['discount_type'] === 'percentage' && ((float) $data['discount_value'] < 1 || (float) $data['discount_value'] > 100)) {
            throw ValidationException::withMessages([
                'discount_value' => __('app.offers.percentage_error'),
            ]);
        }

        $data['days'] = $request->input('days', []);
        $data['is_active'] = $request->boolean('is_active');
        $data['display_on_menu'] = $request->boolean('display_on_menu');

        return $data;
    }
}
