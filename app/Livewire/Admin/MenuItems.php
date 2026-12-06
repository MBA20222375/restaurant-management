<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Section;
use App\Models\Subcategory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.livewire')]
#[Title('Menu items')]
class MenuItems extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public ?int $sectionFilter = null;

    public ?int $categoryFilter = null;

    public ?int $subcategoryFilter = null;

    public string $availabilityFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public ?int $section_id = null;

    public ?int $category_id = null;

    public ?int $subcategory_id = null;

    public string $name = '';

    public string $name_ar = '';

    public string $description = '';

    public string|float $price = '';

    public int $prep_time_minutes = 10;

    public string $availability = 'available';

    /** @var array<int, string> */
    public array $tags = [];

    public $image = null;

    public function updatedSectionFilter(): void
    {
        $this->categoryFilter = null;
        $this->subcategoryFilter = null;
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->subcategoryFilter = null;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSectionId(): void
    {
        $this->category_id = null;
        $this->subcategory_id = null;
    }

    public function updatedCategoryId(): void
    {
        $this->subcategory_id = null;
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->section_id = $this->sectionFilter;
        $this->category_id = $this->categoryFilter;
        $this->subcategory_id = $this->subcategoryFilter;
        $this->name = '';
        $this->name_ar = '';
        $this->description = '';
        $this->price = '';
        $this->prep_time_minutes = 10;
        $this->availability = 'available';
        $this->tags = [];
        $this->image = null;
        $this->showModal = true;
    }

    public function openEdit(int $itemId): void
    {
        $this->resetValidation();

        $item = MenuItem::with('subcategory.category')->findOrFail($itemId);

        $this->editingId = $item->id;
        $this->subcategory_id = $item->subcategory_id;
        $this->category_id = $item->subcategory?->category_id;
        $this->section_id = $item->subcategory?->category?->section_id;
        $this->name = (string) $item->name;
        $this->name_ar = (string) $item->name_ar;
        $this->description = (string) $item->description;
        $this->price = (float) $item->price;
        $this->prep_time_minutes = (int) $item->prep_time_minutes;
        $this->availability = (string) $item->availability;
        $this->tags = $item->tags ?? [];
        $this->image = null;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->image = null;
    }

    public function save(): void
    {
        $data = $this->validate([
            'subcategory_id' => ['required', 'exists:subcategories,id'],
            'name' => ['required', 'string', 'max:200'],
            'name_ar' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'prep_time_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'availability' => ['required', Rule::in(['available', 'out_of_stock'])],
            'tags' => ['nullable', 'array'],
            'tags.*' => [Rule::in(MenuItem::TAGS)],
            'image' => [$this->editingId ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $data['tags'] = array_values($this->tags ?? []);

        $item = $this->editingId ? MenuItem::findOrFail($this->editingId) : new MenuItem;

        if ($this->image) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }

            $data['image_path'] = $this->image->store('menu', 'public');
        }

        unset($data['image']);

        $item->fill($data)->save();

        $this->showModal = false;
        $this->image = null;

        session()->flash('status', $this->editingId
            ? __('app.common.updated_success')
            : __('app.common.created_success'));
    }

    public function delete(int $itemId): void
    {
        $item = MenuItem::findOrFail($itemId);

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        $item->delete();

        session()->flash('status', __('app.common.deleted_success'));
    }

    public function toggleAvailability(int $itemId): void
    {
        $item = MenuItem::findOrFail($itemId);

        $item->update([
            'availability' => $item->availability === 'available' ? 'out_of_stock' : 'available',
        ]);

        session()->flash('status', __('app.common.updated_success'));
    }

    public function render()
    {
        $items = MenuItem::query()
            ->with('subcategory.category.section')
            ->when($this->sectionFilter, fn ($q) => $q->whereHas('subcategory.category', fn ($c) => $c->where('section_id', $this->sectionFilter)))
            ->when($this->categoryFilter, fn ($q) => $q->whereHas('subcategory', fn ($c) => $c->where('category_id', $this->categoryFilter)))
            ->when($this->subcategoryFilter, fn ($q) => $q->where('subcategory_id', $this->subcategoryFilter))
            ->when($this->availabilityFilter !== '', fn ($q) => $q->where('availability', $this->availabilityFilter))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'like', '%'.$this->search.'%')->orWhere('name_ar', 'like', '%'.$this->search.'%')))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.menu-items', [
            'items' => $items,
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::query()
                ->when($this->sectionFilter, fn ($q) => $q->where('section_id', $this->sectionFilter))
                ->orderBy('name')
                ->get(),
            'subcategories' => Subcategory::query()
                ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
                ->orderBy('name')
                ->get(),
            'formCategories' => Category::query()
                ->when($this->section_id, fn ($q) => $q->where('section_id', $this->section_id))
                ->orderBy('name')
                ->get(),
            'formSubcategories' => Subcategory::query()
                ->when($this->category_id, fn ($q) => $q->where('category_id', $this->category_id))
                ->orderBy('name')
                ->get(),
            'allTags' => MenuItem::TAGS,
        ]);
    }
}
