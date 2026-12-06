<div>
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">{{ __('app.nav.menu_management') }}</div>
                    <h2 class="page-title">{{ __('app.nav.items') }}</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-primary" wire:click="openCreate">
                        <x-icon name="plus" class="me-1" />{{ __('app.actions.create') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <div class="card">
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <input type="text" class="form-control" placeholder="{{ __('app.menu.search_by_name') }}" wire:model.live.debounce.300ms="search">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" wire:model.live="sectionFilter">
                                <option value="">{{ __('app.menu.section') }}</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}">{{ $section->localizedName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" wire:model.live="categoryFilter">
                                <option value="">{{ __('app.menu.category') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->localizedName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" wire:model.live="subcategoryFilter">
                                <option value="">{{ __('app.menu.subcategory') }}</option>
                                @foreach ($subcategories as $subcategory)
                                    <option value="{{ $subcategory->id }}">{{ $subcategory->localizedName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" wire:model.live="availabilityFilter">
                                <option value="">{{ __('app.menu.availability') }}</option>
                                <option value="available">{{ __('app.status.availability.available') }}</option>
                                <option value="out_of_stock">{{ __('app.status.availability.out_of_stock') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                        <tr>
                            <th>{{ __('app.fields.name') }}</th>
                            <th>{{ __('app.menu.category') }}</th>
                            <th class="text-end">{{ __('app.fields.price') }}</th>
                            <th class="text-center">{{ __('app.fields.prep_time') }}</th>
                            <th>{{ __('app.menu.availability') }}</th>
                            <th class="text-end"></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($items as $item)
                            <tr wire:key="item-{{ $item->id }}">
                                <td>
                                    <div class="fw-bold">{{ $item->name }}</div>
                                    <div class="small text-secondary">{{ $item->name_ar }}</div>
                                </td>
                                <td class="text-secondary small">
                                    {{ $item->subcategory?->category?->localizedName() }}
                                    · {{ $item->subcategory?->localizedName() }}
                                </td>
                                <td class="text-end">{{ money($item->price) }}</td>
                                <td class="text-center">{{ $item->prep_time_minutes }} {{ __('app.common.minutes_short') }}</td>
                                <td>
                                    <button type="button" class="btn btn-sm {{ $item->availability === 'available' ? 'btn-outline-success' : 'btn-outline-danger' }}"
                                            wire:click="toggleAvailability({{ $item->id }})">
                                        {{ __('app.status.availability.'.$item->availability) }}
                                    </button>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-ghost-secondary" wire:click="openEdit({{ $item->id }})">
                                        <x-icon name="edit" size="16" />
                                    </button>
                                    <button type="button" class="btn btn-sm btn-ghost-danger"
                                            wire:click="delete({{ $item->id }})"
                                            wire:confirm="{{ __('app.common.confirm_delete') }}">
                                        <x-icon name="trash" size="16" />
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary">{{ __('app.menu.no_items') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card-footer">
                    {{ $items->links() }}
                </div>
            </div>
        </div>
    </div>

    @if ($showModal)
        <div class="modal modal-blur fade show d-block" tabindex="-1" style="background: rgba(24,36,50,.6)" wire:key="item-modal">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                {{ $editingId ? __('app.actions.edit') : __('app.actions.create') }}
                            </h5>
                            <button type="button" class="btn-close" wire:click="closeModal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.menu.section') }}</label>
                                    <select class="form-select" wire:model.live="section_id">
                                        <option value="">{{ __('app.common.select_placeholder') }}</option>
                                        @foreach ($sections as $section)
                                            <option value="{{ $section->id }}">{{ $section->localizedName() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.menu.category') }}</label>
                                    <select class="form-select" wire:model.live="category_id">
                                        <option value="">{{ __('app.common.select_placeholder') }}</option>
                                        @foreach ($formCategories as $category)
                                            <option value="{{ $category->id }}">{{ $category->localizedName() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.menu.subcategory') }}</label>
                                    <select class="form-select @error('subcategory_id') is-invalid @enderror" wire:model="subcategory_id">
                                        <option value="">{{ __('app.common.select_placeholder') }}</option>
                                        @foreach ($formSubcategories as $subcategory)
                                            <option value="{{ $subcategory->id }}">{{ $subcategory->localizedName() }}</option>
                                        @endforeach
                                    </select>
                                    @error('subcategory_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('app.fields.name') }}</label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('app.fields.name_ar') }}</label>
                                    <input type="text" class="form-control" wire:model="name_ar">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.fields.price') }}</label>
                                    <input type="number" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" wire:model="price">
                                    @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.fields.prep_time') }}</label>
                                    <input type="number" min="0" max="240" class="form-control" wire:model="prep_time_minutes">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.menu.availability') }}</label>
                                    <select class="form-select" wire:model="availability">
                                        <option value="available">{{ __('app.status.availability.available') }}</option>
                                        <option value="out_of_stock">{{ __('app.status.availability.out_of_stock') }}</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('app.fields.description') }}</label>
                                    <textarea class="form-control" rows="2" wire:model="description"></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('app.fields.tags') }}</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        @foreach ($allTags as $tag)
                                            <label class="form-check">
                                                <input type="checkbox" class="form-check-input" value="{{ $tag }}" wire:model="tags">
                                                <span class="form-check-label">{{ __('app.tag.'.$tag) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('app.fields.image') }}</label>
                                    <input type="file" class="form-control @error('image') is-invalid @enderror" wire:model="image" accept="image/png,image/jpeg">
                                    @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div wire:loading wire:target="image" class="small text-secondary mt-1">{{ __('app.common.uploading') }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" wire:click="closeModal">{{ __('app.actions.cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('app.actions.save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
