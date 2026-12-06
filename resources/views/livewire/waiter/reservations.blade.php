<div wire:poll.30s>
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <div class="page-pretitle">{{ __('app.nav.my_shift') }}</div>
                <h2 class="page-title">{{ __('app.reservations.title') }}</h2>
            </div>
            <div class="col-auto ms-auto">
                <button type="button" class="btn btn-primary" wire:click="openCreate">{{ __('app.reservations.new_reservation') }}</button>
            </div>
        </div>
    </div>

    @if ($notice)
        <div class="alert alert-success">{{ $notice }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label">{{ __('app.reservations.filters_date') }}</label>
                    <input type="date" class="form-control" wire:model.live="date">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('app.reservations.filters_status') }}</label>
                    <select class="form-select" wire:model.live="status">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}">{{ __('app.status.reservation.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('app.common.search') }}</label>
                    <input type="text" class="form-control" placeholder="{{ __('app.reservations.search_hint') }}" wire:model.live.debounce.400ms="q">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary w-100" wire:click="$set('date','');$set('status','');$set('q','')">{{ __('app.common.clear_filters') }}</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>{{ __('app.reservations.title') }}</th>
                        <th>{{ __('app.fields.name') }}</th>
                        <th>{{ __('app.fields.phone') }}</th>
                        <th>{{ __('app.fields.guests') }}</th>
                        <th>{{ __('app.fields.date') }} / {{ __('app.fields.time') }}</th>
                        <th>{{ __('app.fields.table') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th class="w-1">{{ __('app.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $reservation)
                        <tr>
                            <td><span dir="ltr">{{ $reservation->reservation_number }}</span></td>
                            <td>
                                {{ $reservation->customer_name }}
                                @if ($reservation->special_occasion && $reservation->special_occasion !== 'none')
                                    <div class="text-secondary small">{{ __('app.occasion.'.$reservation->special_occasion) ?? $reservation->special_occasion }}</div>
                                @endif
                            </td>
                            <td dir="ltr">{{ $reservation->customer_phone }}</td>
                            <td>{{ $reservation->guests }}</td>
                            <td>{{ $reservation->reservation_date?->format('Y-m-d') }} <span class="text-secondary">{{ substr((string) $reservation->reservation_time, 0, 5) }}</span></td>
                            <td>{{ $reservation->table?->table_number ?? '—' }}</td>
                            <td><x-status-badge :status="$reservation->status" group="reservation" /></td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    @if (in_array($reservation->status, ['confirmed'], true))
                                        <button type="button" class="btn btn-sm btn-primary" wire:click="arrive({{ $reservation->id }})">{{ __('app.reservations.mark_arrived') }}</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="openEdit({{ $reservation->id }})">{{ __('app.common.edit') }}</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="cancel({{ $reservation->id }})" wire:confirm="{{ __('app.common.confirm_delete') }}">{{ __('app.common.cancel') }}</button>
                                        <button type="button" class="btn btn-sm btn-outline-warning" wire:click="noShow({{ $reservation->id }})">{{ __('app.status.reservation.no_show') }}</button>
                                    @else
                                        <a href="{{ route('waiter.reservations.show', $reservation) }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.details') }}</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-secondary">{{ __('app.common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showForm)
        <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editingId ? __('app.reservations.edit_reservation') : __('app.reservations.new_reservation') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeForm"></button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.reservations.reservation_type') }}</label>
                                <div class="form-selectgroup">
                                    <label class="form-selectgroup-item">
                                        <input type="radio" class="form-selectgroup-input" value="scheduled" wire:model.live="type">
                                        <span class="form-selectgroup-label">{{ __('app.fields.date') }}</span>
                                    </label>
                                    <label class="form-selectgroup-item">
                                        <input type="radio" class="form-selectgroup-input" value="immediate" wire:model.live="type">
                                        <span class="form-selectgroup-label">{{ __('app.common.today') }}</span>
                                    </label>
                                </div>
                                <div class="text-secondary small mt-1">{{ $type === 'immediate' ? __('app.reservations.immediate_hint') : __('app.reservations.schedule_hint') }}</div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">{{ __('app.fields.name') }}</label>
                                    <input type="text" class="form-control" wire:model="customer_name">
                                    @error('customer_name') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label required">{{ __('app.fields.phone') }}</label>
                                    <input type="text" class="form-control" dir="ltr" wire:model="customer_phone">
                                    @error('customer_phone') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label required">{{ __('app.fields.guests') }}</label>
                                    <input type="number" class="form-control" min="1" max="30" wire:model="guests">
                                    @error('guests') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                @if ($type === 'scheduled')
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label required">{{ __('app.fields.date') }}</label>
                                        <input type="date" class="form-control" wire:model="reservation_date">
                                        @error('reservation_date') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label required">{{ __('app.fields.time') }}</label>
                                        <input type="time" class="form-control" wire:model="reservation_time">
                                        @error('reservation_time') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                @endif
                                <div class="col-md-3 mb-3">
                                    <label class="form-label required">{{ __('app.fields.time') }}</label>
                                    <select class="form-select" wire:model="duration_minutes">
                                        @foreach ($durations as $minutes)
                                            <option value="{{ $minutes }}">{{ $minutes }} {{ __('app.common.minutes_short') }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">{{ __('app.fields.table') }}</label>
                                    <select class="form-select" wire:model="table_id">
                                        <option value="">{{ __('app.reservations.auto_assign') }}</option>
                                        @foreach ($tables as $table)
                                            <option value="{{ $table->id }}">{{ $table->table_number }} ({{ $table->min_members }}-{{ $table->max_members }})</option>
                                        @endforeach
                                    </select>
                                    @error('table_id') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">{{ __('app.reservations.table_type') }}</label>
                                    <select class="form-select" wire:model="table_type">
                                        <option value="">{{ __('app.reservations.any_table') }}</option>
                                        @foreach ($types as $option)
                                            <option value="{{ $option }}">{{ __('app.type.'.$option) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">{{ __('app.fields.special_occasion') }}</label>
                                    <select class="form-select" wire:model="special_occasion">
                                        @foreach ($occasions as $option)
                                            <option value="{{ $option }}">{{ ucfirst($option) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 mb-1">
                                    <label class="form-label">{{ __('app.fields.notes') }}</label>
                                    <textarea class="form-control" rows="2" wire:model="notes"></textarea>
                                    @error('notes') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" wire:click="closeForm">{{ __('app.common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">{{ __('app.common.save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
