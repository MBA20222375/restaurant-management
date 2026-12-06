@extends('layouts.app')

@section('title', __('app.orders.new_order'))
@section('pretitle', __('app.nav.my_shift'))

@section('content')
    <div class="card" style="max-width:720px">
        <div class="card-body">
            @if ($reservation)
                <div class="alert alert-info">
                    {{ __('app.reservations.for_reservation', ['number' => $reservation->reservation_number]) }}
                    · {{ $reservation->customer_name }} · {{ substr($reservation->reservation_time, 0, 5) }}
                </div>
            @endif

            <form method="POST" action="{{ route('waiter.orders.store') }}">
                @csrf
                @if ($reservation)
                    <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="customer_name">{{ __('app.fields.customer_name') }}</label>
                        <input type="text" id="customer_name" name="customer_name" class="form-control"
                               value="{{ old('customer_name', $reservation?->customer_name) }}" maxlength="120" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="customer_phone">{{ __('app.fields.phone') }}</label>
                        <input type="text" id="customer_phone" name="customer_phone" class="form-control"
                               value="{{ old('customer_phone', $reservation?->customer_phone) }}" placeholder="01012345678" required>
                        <small class="form-hint">{{ __('app.orders.phone_hint') }}</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="guests">{{ __('app.fields.guests') }}</label>
                        <input type="number" id="guests" name="guests" class="form-control" min="1" max="30"
                               value="{{ old('guests', $reservation?->guests ?? 2) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="table_id">{{ __('app.fields.table') }}</label>
                        <select id="table_id" name="table_id" class="form-select" required>
                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                            @foreach ($tables as $table)
                                <option value="{{ $table->id }}"
                                        @selected((string) old('table_id', $reservation?->table_id) === (string) $table->id)>
                                    {{ $table->table_number }} · {{ __('app.type.'.$table->type) }} ·
                                    {{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}
                                    ({{ __('app.status.table.'.$table->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="notes">{{ __('app.fields.notes') }}</label>
                        <textarea id="notes" name="notes" class="form-control" rows="2" maxlength="500">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary">{{ __('app.orders.create_and_add_items') }}</button>
                    <a href="{{ route('waiter.orders.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
