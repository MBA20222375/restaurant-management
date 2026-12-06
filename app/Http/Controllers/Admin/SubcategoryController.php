<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Section;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubcategoryController extends Controller
{
    public function index(Request $request): View
    {
        $subcategories = Subcategory::query()
            ->with('category.section')
            ->withCount('menuItems')
            ->when($request->filled('section'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('section_id', $request->integer('section'))))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->orderBy('category_id')
            ->orderBy('display_order')
            ->paginate(15)
            ->withQueryString();

        return view('admin.subcategories.index', [
            'subcategories' => $subcategories,
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::with('section')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.subcategories.form', [
            'subcategory' => new Subcategory([
                'category_id' => $request->integer('category') ?: null,
                'display_order' => (int) Subcategory::max('display_order') + 1,
                'is_active' => true,
            ]),
            'categories' => Category::with('section')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Subcategory::create($this->validated($request));

        return redirect()->route('admin.subcategories.index')->with('status', __('app.common.created_success'));
    }

    public function edit(Subcategory $subcategory): View
    {
        return view('admin.subcategories.form', [
            'subcategory' => $subcategory,
            'categories' => Category::with('section')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Subcategory $subcategory): RedirectResponse
    {
        $subcategory->update($this->validated($request, $subcategory));

        return redirect()->route('admin.subcategories.index')->with('status', __('app.common.updated_success'));
    }

    public function destroy(Subcategory $subcategory): RedirectResponse
    {
        if ($subcategory->menuItems()->exists()) {
            return back()->withErrors(['subcategory' => __('app.menu.cannot_delete_has_items')]);
        }

        $subcategory->delete();

        return redirect()->route('admin.subcategories.index')->with('status', __('app.common.deleted_success'));
    }

    public function move(Request $request, Subcategory $subcategory): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $neighbour = Subcategory::query()
            ->where('category_id', $subcategory->category_id)
            ->where('display_order', $direction === 'up' ? '<' : '>', $subcategory->display_order)
            ->orderBy('display_order', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            $order = $subcategory->display_order;
            $subcategory->update(['display_order' => $neighbour->display_order]);
            $neighbour->update(['display_order' => $order]);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Subcategory $subcategory = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'display_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
