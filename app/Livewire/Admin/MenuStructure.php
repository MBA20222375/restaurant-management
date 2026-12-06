<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Section;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Menu structure')]
class MenuStructure extends Component
{
    public string $type = 'sections';

    public bool $showModal = false;

    public ?int $editingId = null;

    public ?int $parentId = null;

    public string $name = '';

    public string $name_ar = '';

    public string $description = '';

    public int $display_order = 0;

    public bool $is_active = true;

    public function mount(string $type = 'sections', ?int $edit = null): void
    {
        $this->type = in_array($type, ['sections', 'categories', 'subcategories'], true) ? $type : 'sections';

        if ($edit) {
            $this->openEdit($edit);
        }
    }

    private function modelClass(): string
    {
        return match ($this->type) {
            'categories' => Category::class,
            'subcategories' => Subcategory::class,
            default => Section::class,
        };
    }

    private function parentField(): ?string
    {
        return match ($this->type) {
            'categories' => 'section_id',
            'subcategories' => 'category_id',
            default => null,
        };
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->parentId = null;
        $this->name = '';
        $this->name_ar = '';
        $this->description = '';
        $this->display_order = (int) $this->modelClass()::max('display_order') + 1;
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();

        /** @var Model $record */
        $record = $this->modelClass()::findOrFail($id);

        $this->editingId = $record->getKey();
        $this->parentId = $this->parentField() ? $record->getAttribute($this->parentField()) : null;
        $this->name = (string) $record->getAttribute('name');
        $this->name_ar = (string) $record->getAttribute('name_ar');
        $this->description = (string) $record->getAttribute('description');
        $this->display_order = (int) $record->getAttribute('display_order');
        $this->is_active = (bool) $record->getAttribute('is_active');
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $rules = [
            'name' => array_filter([
                'required', 'string', 'max:100',
                $this->type === 'sections'
                    ? Rule::unique('sections', 'name')->ignore($this->editingId)
                    : null,
            ]),
            'name_ar' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'display_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];

        if ($this->parentField()) {
            $rules['parentId'] = ['required', 'exists:'.($this->type === 'categories' ? 'sections' : 'categories').',id'];
        }

        $this->validate($rules);

        $data = [
            'name' => $this->name,
            'name_ar' => $this->name_ar !== '' ? $this->name_ar : null,
            'description' => $this->description !== '' ? $this->description : null,
            'display_order' => $this->display_order,
            'is_active' => $this->is_active,
        ];

        if ($this->parentField()) {
            $data[$this->parentField()] = $this->parentId;
        }

        $class = $this->modelClass();

        if ($this->editingId) {
            $class::findOrFail($this->editingId)->update($data);
        } else {
            $class::create($data);
        }

        $this->showModal = false;

        session()->flash('status', $this->editingId
            ? __('app.common.updated_success')
            : __('app.common.created_success'));
    }

    public function delete(int $id): void
    {
        $class = $this->modelClass();

        /** @var Model $record */
        $record = $class::findOrFail($id);

        $blocked = match ($this->type) {
            'sections' => $record->categories()->exists(),
            'categories' => $record->subcategories()->exists() || $record->menuItems()->exists(),
            default => $record->menuItems()->exists(),
        };

        if ($blocked) {
            $this->addError('delete', match ($this->type) {
                'sections' => __('app.menu.cannot_delete_has_categories'),
                'categories' => __('app.menu.cannot_delete_has_subcategories'),
                default => __('app.menu.cannot_delete_has_items'),
            });

            return;
        }

        $record->delete();

        session()->flash('status', __('app.common.deleted_success'));
    }

    public function move(int $id, string $direction): void
    {
        $class = $this->modelClass();

        /** @var Model $record */
        $record = $class::findOrFail($id);

        $query = $class::query();

        if ($this->type === 'categories') {
            $query->where('section_id', $record->section_id);
        }

        if ($this->type === 'subcategories') {
            $query->where('category_id', $record->category_id);
        }

        $neighbour = $query
            ->where('display_order', $direction === 'up' ? '<' : '>', $record->display_order)
            ->orderBy('display_order', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            $order = $record->display_order;
            $record->update(['display_order' => $neighbour->display_order]);
            $neighbour->update(['display_order' => $order]);
        }
    }

    public function render()
    {
        $rows = match ($this->type) {
            'categories' => Category::with('section')->withCount('subcategories')->orderBy('section_id')->orderBy('display_order')->get(),
            'subcategories' => Subcategory::with('category')->withCount('menuItems')->orderBy('category_id')->orderBy('display_order')->get(),
            default => Section::withCount('categories')->orderBy('display_order')->get(),
        };

        return view('livewire.admin.menu-structure', [
            'rows' => $rows,
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
