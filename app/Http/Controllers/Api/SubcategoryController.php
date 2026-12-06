<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubcategoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $subcategories = Subcategory::query()
            ->with('category.section')
            ->withCount('menuItems')
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->orderBy('display_order')
            ->get();

        return $this->ok($subcategories->map(fn (Subcategory $subcategory) => $this->payload($subcategory)));
    }

    public function byCategory(Category $category): JsonResponse
    {
        return $this->ok(
            $category->subcategories()->withCount('menuItems')->get()
                ->map(fn (Subcategory $subcategory) => $this->payload($subcategory))
        );
    }

    public function show(Subcategory $subcategory): JsonResponse
    {
        $subcategory->load(['category.section', 'menuItems']);

        return $this->ok($this->payload($subcategory) + [
            'category' => $subcategory->category?->only(['id', 'name', 'name_ar']),
            'items' => $subcategory->menuItems->map->only(['id', 'name', 'name_ar', 'price', 'availability']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $subcategory = Subcategory::create($this->validated($request));

        return $this->ok($this->payload($subcategory), __('app.common.created_success'), 201);
    }

    public function update(Request $request, Subcategory $subcategory): JsonResponse
    {
        $subcategory->update($this->validated($request));

        return $this->ok($this->payload($subcategory), __('app.common.updated_success'));
    }

    public function destroy(Subcategory $subcategory): JsonResponse
    {
        if ($subcategory->menuItems()->exists()) {
            return $this->fail(__('app.menu.cannot_delete_has_items'), [], 422);
        }

        $subcategory->delete();

        return $this->ok(null, __('app.common.deleted_success'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Subcategory $subcategory): array
    {
        return [
            'id' => $subcategory->id,
            'category_id' => $subcategory->category_id,
            'name' => $subcategory->name,
            'name_ar' => $subcategory->name_ar,
            'description' => $subcategory->description,
            'display_order' => $subcategory->display_order,
            'is_active' => $subcategory->is_active,
            'items_count' => $subcategory->menu_items_count ?? $subcategory->menuItems()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['display_order' => $request->integer('display_order', 0), 'is_active' => $request->boolean('is_active', true)];
    }
}
