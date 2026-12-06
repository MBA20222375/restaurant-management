<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->with('section')
            ->withCount('subcategories')
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->integer('section_id')))
            ->orderBy('display_order')
            ->get();

        return $this->ok($categories->map(fn (Category $category) => $this->payload($category)));
    }

    public function bySection(Section $section): JsonResponse
    {
        return $this->ok(
            $section->categories()->withCount('subcategories')->get()
                ->map(fn (Category $category) => $this->payload($category))
        );
    }

    public function show(Category $category): JsonResponse
    {
        $category->load(['section', 'subcategories.menuItems']);

        return $this->ok($this->payload($category) + [
            'section' => $category->section?->only(['id', 'name', 'name_ar']),
            'subcategories' => $category->subcategories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $category = Category::create($this->validated($request));

        return $this->ok($this->payload($category), __('app.common.created_success'), 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $category->update($this->validated($request));

        return $this->ok($this->payload($category), __('app.common.updated_success'));
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->subcategories()->exists() || $category->menuItems()->exists()) {
            return $this->fail(__('app.menu.cannot_delete_has_subcategories'), [], 422);
        }

        $category->delete();

        return $this->ok(null, __('app.common.deleted_success'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Category $category): array
    {
        return [
            'id' => $category->id,
            'section_id' => $category->section_id,
            'name' => $category->name,
            'name_ar' => $category->name_ar,
            'description' => $category->description,
            'display_order' => $category->display_order,
            'is_active' => $category->is_active,
            'subcategories_count' => $category->subcategories_count ?? $category->subcategories()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['display_order' => $request->integer('display_order', 0), 'is_active' => $request->boolean('is_active', true)];
    }
}
