<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Section;
use App\Services\OfferService;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private readonly OfferService $offers) {}

    public function index(): View
    {
        $sections = Section::query()
            ->active()
            ->with(['categories' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('display_order')
            ->get();

        $items = MenuItem::query()
            ->with('subcategory.category.section')
            ->whereHas('subcategory', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        return view('public.menu.index', [
            'sections' => $sections,
            'items' => $items,
            'prices' => $this->offers->priceMap($items),
        ]);
    }

    public function section(Section $section): View
    {
        $section->load([
            'categories' => fn ($q) => $q->where('is_active', true)->with([
                'subcategories' => fn ($s) => $s->where('is_active', true)->with('menuItems'),
            ]),
        ]);

        $items = $section->categories
            ->flatMap(fn ($category) => $category->subcategories->flatMap->menuItems);

        return view('public.menu.section', [
            'section' => $section,
            'sections' => Section::active()->orderBy('display_order')->get(),
            'items' => $items,
            'prices' => $this->offers->priceMap($items->values()),
        ]);
    }
}
