<div>
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">{{ __('app.nav.my_shift') }}</div>
                    <h2 class="page-title">{{ __('app.orders.new_order') }}</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="card" style="max-width:720px">
                <div class="card-body">
                    @if ($reservation)
                        <div class="alert alert-info">
                            {{ __('app.reservations.for_reservation', ['number' => $reservation->reservation_number]) }}
                            · {{ $reservation->customer_name }} · {{ substr($reservation->reservation_time, 0, 5) }}
                        </div>
                    @endif

                    <form wire:submit="save">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="customer_name">{{ __('app.fields.customer_name') }}</label>
                                <input type="text" id="customer_name" class="form-control @error('customer_name') is-invalid @enderror"
                                       wire:model="customer_name" maxlength="120" required>
                                @error('customer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="customer_phone">{{ __('app.fields.phone') }}</label>
                                <input type="text" id="customer_phone" class="form-control @error('customer_phone') is-invalid @enderror"
                                       wire:model="customer_phone" placeholder="01012345678" required>
                                @error('customer_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="form-hint">{{ __('app.orders.phone_hint') }}</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="guests">{{ __('app.fields.guests') }}</label>
                                <input type="number" id="guests" class="form-control @error('guests') is-invalid @enderror"
                                       wire:model="guests" min="1" max="30" required>
                                @error('guests') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="table_id">{{ __('app.fields.table') }}</label>
                                <select id="table_id" class="form-select @error('table_id') is-invalid @enderror" wire:model="table_id" required>
                                    <option value="">{{ __('app.common.select_placeholder') }}</option>
                                    @foreach ($tables as $table)
                                        <option value="{{ $table->id }}">
                                            {{ $table->table_number }} · {{ __('app.type.'.$table->type) }} ·
                                            {{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}
                                            ({{ __('app.status.table.'.$table->status) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('table_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="notes">{{ __('app.fields.notes') }}</label>
                                <textarea id="notes" class="form-control" rows="2" maxlength="500" wire:model="notes"></textarea>
                            </div>
                        </div>

                        <div class="mt-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                {{ __('app.orders.create_and_add_items') }}
                            </button>
                            <a href="{{ route('waiter.orders.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
