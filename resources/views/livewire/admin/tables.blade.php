<div wire:poll.20s>
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">{{ __('app.tables.title') }}</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list">
                    <a href="{{ route('admin.tables.qr.sheet') }}" class="btn btn-outline-secondary" target="_blank">{{ __('app.tables.qr_sheet_title') }}</a>
                    <button type="button" class="btn btn-primary" wire:click="openCreate">{{ __('app.tables.new_table') }}</button>
                </div>
            </div>
        </div>
    </div>

    @if ($notice)
        <div class="alert alert-success">{{ $notice }}</div>
    @endif

    @error('table')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label">{{ __('app.fields.type') }}</label>
                    <select class="form-select" wire:model.live="typeFilter">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($types as $option)
                            <option value="{{ $option }}">{{ __('app.type.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('app.fields.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}">{{ __('app.status.table.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-primary w-100" wire:click="generateMissing">{{ __('app.tables.generate_missing_qr') }}</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row row-cards">
        @forelse ($tables as $table)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card table-card status-{{ $table->status }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="h2 mb-0">{{ $table->table_number }}</div>
                                <div class="text-secondary small">{{ __('app.type.'.$table->type) }}</div>
                            </div>
                            <x-status-badge :status="$table->status" group="table" />
                        </div>
                        <div class="text-secondary small mt-2">{{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}</div>
                        <div class="text-secondary small">{{ $table->location ?: '—' }}</div>
                        <div class="mt-3 d-flex gap-1 flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="showQr({{ $table->id }})">{{ __('app.tables.qr') }}</button>
                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $table->id }})">{{ __('app.common.edit') }}</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $table->id }})" wire:confirm="{{ __('app.common.confirm_delete') }}">{{ __('app.common.delete') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="card-body text-secondary">{{ __('app.common.no_records') }}</div></div>
            </div>
        @endforelse
    </div>

    @if ($showForm)
        <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editingId ? __('app.common.edit') : __('app.tables.new_table') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeForm"></button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.table_number') }}</label>
                                <input type="text" class="form-control" wire:model="table_number">
                                @error('table_number') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">{{ __('app.fields.type') }}</label>
                                    <select class="form-select" wire:model="type">
                                        @foreach ($types as $option)
                                            <option value="{{ $option }}">{{ __('app.type.'.$option) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">{{ __('app.fields.status') }}</label>
                                    <select class="form-select" wire:model="status">
                                        @foreach ($statuses as $option)
                                            <option value="{{ $option }}">{{ __('app.status.table.'.$option) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">{{ __('app.fields.min_members') }}</label>
                                    <input type="number" class="form-control" wire:model="min_members" min="1" max="50">
                                    @error('min_members') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">{{ __('app.fields.max_members') }}</label>
                                    <input type="number" class="form-control" wire:model="max_members" min="1" max="50">
                                    @error('max_members') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('app.fields.location') }}</label>
                                <input type="text" class="form-control" wire:model="location">
                                @error('location') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('app.fields.notes') }}</label>
                                <textarea class="form-control" rows="2" wire:model="notes"></textarea>
                                @error('notes') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" wire:click="closeForm">{{ __('app.common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('app.common.save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif

    @if ($qrTable && $qrSvg)
        <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('app.tables.qr_modal_title', ['number' => $qrTable->table_number]) }}</h5>
                        <button type="button" class="btn-close" wire:click="closeQr"></button>
                    </div>
                    <div class="modal-body text-center">
                        <div class="mb-3">{!! $qrSvg !!}</div>
                        <div class="text-secondary small text-break" dir="ltr">{{ $qrTable->qrUrl() }}</div>
                    </div>
                    <div class="modal-footer">
                        <a href="{{ route('admin.tables.qr.png', $qrTable) }}" class="btn btn-outline-secondary">{{ __('app.tables.download_png') }}</a>
                        <button type="button" class="btn btn-outline-danger" wire:click="regenerateQr({{ $qrTable->id }})">{{ __('app.tables.regenerate_qr') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="closeQr">{{ __('app.common.close') }}</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
