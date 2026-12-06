<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Section;
use App\Models\Subcategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = MenuItem::query()
            ->with('subcategory.category.section')
            ->when($request->filled('section'), fn ($q) => $q->whereHas('subcategory.category', fn ($c) => $c->where('section_id', $request->integer('section'))))
            ->when($request->filled('category'), fn ($q) => $q->whereHas('subcategory', fn ($c) => $c->where('category_id', $request->integer('category'))))
            ->when($request->filled('subcategory'), fn ($q) => $q->where('subcategory_id', $request->integer('subcategory')))
            ->when($request->filled('availability'), fn ($q) => $q->where('availability', $request->string('availability')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.items.index', [
            'items' => $items,
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::with('section')->orderBy('name')->get(),
            'subcategories' => Subcategory::with('category')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.items.form', [
            'item' => new MenuItem([
                'subcategory_id' => $request->integer('subcategory') ?: null,
                'availability' => 'available',
                'prep_time_minutes' => 10,
                'tags' => [],
            ]),
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::with('section')->orderBy('name')->get(),
            'subcategories' => Subcategory::with('category')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('menu', 'public');
        }

        MenuItem::create($data);

        return redirect()->route('admin.items.index')->with('status', __('app.common.created_success'));
    }

    public function edit(MenuItem $item): View
    {
        return view('admin.items.form', [
            'item' => $item,
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::with('section')->orderBy('name')->get(),
            'subcategories' => Subcategory::with('category')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, MenuItem $item): RedirectResponse
    {
        $data = $this->validated($request, false);

        if ($request->hasFile('image')) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }

            $data['image_path'] = $request->file('image')->store('menu', 'public');
        }

        $item->update($data);

        return redirect()->route('admin.items.index')->with('status', __('app.common.updated_success'));
    }

    public function destroy(MenuItem $item): RedirectResponse
    {
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        $item->delete();

        return redirect()->route('admin.items.index')->with('status', __('app.common.deleted_success'));
    }

    /**
     * Categories of one section, for the cascading dropdowns.
     */
    public function categoryOptions(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->where('section_id', $request->integer('section_id'))
            ->orderBy('display_order')
            ->get(['id', 'name', 'name_ar']);

        return response()->json($categories->map(fn (Category $category) => [
            'id' => $category->id,
            'name' => $category->localizedName(),
        ]));
    }

    /**
     * Subcategories of one category, for the cascading dropdowns.
     */
    public function subcategoryOptions(Request $request): JsonResponse
    {
        $subcategories = Subcategory::query()
            ->where('category_id', $request->integer('category_id'))
            ->orderBy('display_order')
            ->get(['id', 'name', 'name_ar']);

        return response()->json($subcategories->map(fn (Subcategory $subcategory) => [
            'id' => $subcategory->id,
            'name' => $subcategory->localizedName(),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'subcategory_id' => ['required', 'exists:subcategories,id'],
            'name' => ['required', 'string', 'max:200'],
            'name_ar' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'prep_time_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'availability' => ['required', Rule::in(['available', 'out_of_stock'])],
            'tags' => ['nullable', 'array'],
            'tags.*' => [Rule::in(MenuItem::TAGS)],
        ]);

        $data['tags'] = $request->input('tags', []);
        unset($data['image']);

        return $data;
    }
}
