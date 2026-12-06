<div>
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <div class="page-pretitle">{{ __('app.nav.administration') }}</div>
                <h2 class="page-title">{{ __('app.nav.users') }}</h2>
            </div>
            <div class="col-auto ms-auto">
                <button type="button" class="btn btn-primary" wire:click="openCreate">{{ __('app.users.new') }}</button>
            </div>
        </div>
    </div>

    @if ($notice)
        <div class="alert alert-success">{{ $notice }}</div>
    @endif
    @error('staff')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label">{{ __('app.fields.role') }}</label>
                    <select class="form-select" wire:model.live="filterRole">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}">{{ __('app.roles.'.$role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('app.common.search') }}</label>
                    <input type="text" class="form-control" wire:model.live.debounce.400ms="q">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary w-100" wire:click="$set('filterRole','');$set('q','')">{{ __('app.common.clear_filters') }}</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>{{ __('app.fields.name') }}</th>
                        <th>{{ __('app.fields.email') }}</th>
                        <th>{{ __('app.fields.phone') }}</th>
                        <th>{{ __('app.fields.role') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th class="w-1">{{ __('app.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td dir="ltr">{{ $user->email }}</td>
                            <td dir="ltr">{{ $user->phone ?: '—' }}</td>
                            <td>{{ __('app.roles.'.$user->role) }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge bg-green-lt">{{ __('app.common.yes') }}</span>
                                @else
                                    <span class="badge bg-red-lt">{{ __('app.common.no') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $user->id }})">{{ __('app.common.edit') }}</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="toggleActive({{ $user->id }})">{{ $user->is_active ? __('app.common.no') : __('app.common.yes') }}</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('app.common.confirm_delete') }}">{{ __('app.common.delete') }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">{{ __('app.common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showForm)
        <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editingId ? __('app.users.edit') : __('app.users.new') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeForm"></button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.name') }}</label>
                                <input type="text" class="form-control" wire:model="name">
                                @error('name') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.email') }}</label>
                                <input type="email" class="form-control" dir="ltr" wire:model="email">
                                @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('app.fields.phone') }}</label>
                                <input type="text" class="form-control" dir="ltr" wire:model="phone">
                                @error('phone') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.role') }}</label>
                                <select class="form-select" wire:model="formRole">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role }}">{{ __('app.roles.'.$role) }}</option>
                                    @endforeach
                                </select>
                                @error('formRole') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label @if (! $editingId) required @endif">{{ __('app.fields.password') }}</label>
                                <input type="password" class="form-control" wire:model="password" autocomplete="new-password">
                                <div class="text-secondary small mt-1">{{ $editingId ? __('app.users.password_keep_hint') : __('app.users.password_hint') }}</div>
                                @error('password') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label @if (! $editingId) required @endif">{{ __('app.fields.password_confirmation') }}</label>
                                <input type="password" class="form-control" wire:model="password_confirmation" autocomplete="new-password">
                            </div>
                            <label class="form-check">
                                <input type="checkbox" class="form-check-input" wire:model="is_active">
                                <span class="form-check-label">{{ __('app.fields.active_account') }}</span>
                            </label>
                            @error('is_active') <div class="text-danger small">{{ $message }}</div> @enderror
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
</div>
