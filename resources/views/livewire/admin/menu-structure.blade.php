<div>
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">{{ __('app.nav.menu_management') }}</div>
                    <h2 class="page-title">
                        {{ match ($type) {
                            'categories' => __('app.nav.categories'),
                            'subcategories' => __('app.nav.subcategories'),
                            default => __('app.nav.sections'),
                        } }}
                    </h2>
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
            @error('delete') <div class="alert alert-danger">{{ $message }}</div> @enderror

            <div class="card">
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                        <tr>
                            <th>{{ __('app.fields.name') }}</th>
                            @if ($type !== 'sections')
                                <th>{{ $type === 'categories' ? __('app.menu.section') : __('app.menu.category') }}</th>
                            @endif
                            <th class="text-center">{{ __('app.fields.display_order') }}</th>
                            <th class="text-center">{{ __('app.fields.status') }}</th>
                            <th class="text-end"></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $row)
                            <tr wire:key="{{ $type }}-{{ $row->id }}">
                                <td>
                                    <div class="fw-bold">{{ $row->name }}</div>
                                    <div class="small text-secondary">{{ $row->name_ar }}</div>
                                </td>
                                @if ($type === 'categories')
                                    <td class="text-secondary">{{ $row->section?->localizedName() }}</td>
                                @elseif ($type === 'subcategories')
                                    <td class="text-secondary">{{ $row->category?->localizedName() }}</td>
                                @endif
                                <td class="text-center">{{ $row->display_order }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $row->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $row->is_active ? __('app.actions.active') : __('app.actions.inactive') }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-list justify-content-end">
                                        <button type="button" class="btn btn-sm btn-ghost-secondary" wire:click="move({{ $row->id }}, 'up')" title="{{ __('app.actions.move_up') }}">
                                            <x-icon name="arrow-up" size="16" />
                                        </button>
                                        <button type="button" class="btn btn-sm btn-ghost-secondary" wire:click="move({{ $row->id }}, 'down')" title="{{ __('app.actions.move_down') }}">
                                            <x-icon name="arrow-down" size="16" />
                                        </button>
                                        <button type="button" class="btn btn-sm btn-ghost-secondary" wire:click="openEdit({{ $row->id }})">
                                            <x-icon name="edit" size="16" />
                                        </button>
                                        <button type="button" class="btn btn-sm btn-ghost-danger"
                                                wire:click="delete({{ $row->id }})"
                                                wire:confirm="{{ __('app.common.confirm_delete') }}">
                                            <x-icon name="trash" size="16" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary">{{ __('app.common.no_records') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if ($showModal)
        <div class="modal modal-blur fade show d-block" tabindex="-1" style="background: rgba(24,36,50,.6)" wire:key="structure-modal">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $editingId ? __('app.actions.edit') : __('app.actions.create') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                @if ($type === 'categories')
                                    <div class="col-12">
                                        <label class="form-label">{{ __('app.menu.section') }}</label>
                                        <select class="form-select @error('parentId') is-invalid @enderror" wire:model="parentId">
                                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                                            @foreach ($sections as $section)
                                                <option value="{{ $section->id }}">{{ $section->localizedName() }}</option>
                                            @endforeach
                                        </select>
                                        @error('parentId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @endif

                                @if ($type === 'subcategories')
                                    <div class="col-12">
                                        <label class="form-label">{{ __('app.menu.category') }}</label>
                                        <select class="form-select @error('parentId') is-invalid @enderror" wire:model="parentId">
                                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->localizedName() }}</option>
                                            @endforeach
                                        </select>
                                        @error('parentId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @endif

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('app.fields.name') }}</label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('app.fields.name_ar') }}</label>
                                    <input type="text" class="form-control" wire:model="name_ar">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">{{ __('app.fields.description') }}</label>
                                    <input type="text" class="form-control" wire:model="description">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('app.fields.display_order') }}</label>
                                    <input type="number" min="0" class="form-control" wire:model="display_order">
                                </div>
                                <div class="col-12">
                                    <label class="form-check form-switch">
                                        <input type="checkbox" class="form-check-input" wire:model="is_active">
                                        <span class="form-check-label">{{ __('app.actions.active') }}</span>
                                    </label>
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
