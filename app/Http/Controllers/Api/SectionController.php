<?php

namespace App\Http\Controllers\Api;

use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SectionController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->ok(
            Section::query()->withCount('categories')->orderBy('display_order')->get()
                ->map(fn (Section $section) => $this->payload($section))
        );
    }

    public function show(Section $section): JsonResponse
    {
        $section->load(['categories.subcategories.menuItems']);

        return $this->ok($this->payload($section) + ['categories' => $section->categories]);
    }

    public function store(Request $request): JsonResponse
    {
        $section = Section::create($this->validated($request));

        return $this->ok($this->payload($section), __('app.common.created_success'), 201);
    }

    public function update(Request $request, Section $section): JsonResponse
    {
        $section->update($this->validated($request, $section));

        return $this->ok($this->payload($section), __('app.common.updated_success'));
    }

    public function destroy(Section $section): JsonResponse
    {
        if ($section->categories()->exists()) {
            return $this->fail(__('app.menu.cannot_delete_has_categories'), [], 422);
        }

        $section->delete();

        return $this->ok(null, __('app.common.deleted_success'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Section $section): array
    {
        return [
            'id' => $section->id,
            'name' => $section->name,
            'name_ar' => $section->name_ar,
            'description' => $section->description,
            'display_order' => $section->display_order,
            'is_active' => $section->is_active,
            'categories_count' => $section->categories_count ?? $section->categories()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Section $section = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('sections', 'name')->ignore($section?->id)],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['display_order' => $request->integer('display_order', 0), 'is_active' => $request->boolean('is_active', true)];
    }
}
