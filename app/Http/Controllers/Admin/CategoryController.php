<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->with('section')
            ->withCount(['subcategories', 'menuItems'])
            ->when($request->filled('section'), fn ($q) => $q->where('section_id', $request->integer('section')))
            ->orderBy('section_id')
            ->orderBy('display_order')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'sections' => Section::orderBy('display_order')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.categories.form', [
            'category' => new Category([
                'section_id' => $request->integer('section') ?: null,
                'display_order' => (int) Category::max('display_order') + 1,
                'is_active' => true,
            ]),
            'sections' => Section::orderBy('display_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request));

        return redirect()->route('admin.categories.index')->with('status', __('app.common.created_success'));
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'sections' => Section::orderBy('display_order')->get(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.categories.index')->with('status', __('app.common.updated_success'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->subcategories()->exists() || $category->menuItems()->exists()) {
            return back()->withErrors(['category' => __('app.menu.cannot_delete_has_subcategories')]);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', __('app.common.deleted_success'));
    }

    public function move(Request $request, Category $category): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $neighbour = Category::query()
            ->where('section_id', $category->section_id)
            ->where('display_order', $direction === 'up' ? '<' : '>', $category->display_order)
            ->orderBy('display_order', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            $order = $category->display_order;
            $category->update(['display_order' => $neighbour->display_order]);
            $neighbour->update(['display_order' => $order]);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'display_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
