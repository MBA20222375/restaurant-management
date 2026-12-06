<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(): View
    {
        return view('admin.sections.index', [
            'sections' => Section::query()
                ->withCount('categories')
                ->orderBy('display_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.sections.form', [
            'section' => new Section(['display_order' => (int) Section::max('display_order') + 1, 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Section::create($this->validated($request));

        return redirect()->route('admin.sections.index')->with('status', __('app.common.created_success'));
    }

    public function edit(Section $section): View
    {
        return view('admin.sections.form', ['section' => $section]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $section->update($this->validated($request, $section));

        return redirect()->route('admin.sections.index')->with('status', __('app.common.updated_success'));
    }

    public function destroy(Section $section): RedirectResponse
    {
        if ($section->categories()->exists()) {
            return back()->withErrors(['section' => __('app.menu.cannot_delete_has_categories')]);
        }

        $section->delete();

        return redirect()->route('admin.sections.index')->with('status', __('app.common.deleted_success'));
    }

    public function move(Request $request, Section $section): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $neighbour = Section::query()
            ->where('display_order', $direction === 'up' ? '<' : '>', $section->display_order)
            ->orderBy('display_order', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            $order = $section->display_order;
            $section->update(['display_order' => $neighbour->display_order]);
            $neighbour->update(['display_order' => $order]);
        }

        return back();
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
            'display_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
