@extends('layouts.app')

@section('title', $reservation->exists ? __('app.reservations.edit_reservation') : __('app.reservations.new_reservation'))
@section('pretitle', __('app.reservations.title'))

@section('content')
    <div class="card" style="max-width:860px">
        <div class="card-body">
            <form method="POST" action="{{ $reservation->exists ? route('waiter.reservations.update', $reservation) : route('waiter.reservations.store') }}">
                @csrf
                @if ($reservation->exists) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">{{ __('app.fields.type') }}</label>
                        <div class="d-flex gap-3">
                            @foreach (['immediate', 'scheduled'] as $type)
                                <label class="form-check">
                                    <input type="radio" name="type" value="{{ $type }}" class="form-check-input"
                                           @checked(old('type', $reservation->type) === $type)>
                                    <span class="form-check-label">{{ __('app.type.'.$type) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="form-hint">{{ __('app.reservations.immediate_hint') }}</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="customer_name">{{ __('app.fields.customer_name') }}</label>
                        <input type="text" id="customer_name" name="customer_name" class="form-control" maxlength="120"
                               value="{{ old('customer_name', $reservation->customer_name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="customer_phone">{{ __('app.fields.phone') }}</label>
                        <input type="text" id="customer_phone" name="customer_phone" class="form-control"
                               value="{{ old('customer_phone', $reservation->customer_phone) }}" placeholder="01012345678" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="guests">{{ __('app.fields.guests') }}</label>
                        <input type="number" id="guests" name="guests" min="1" max="30" class="form-control"
                               value="{{ old('guests', $reservation->guests ?? 2) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="duration_minutes">{{ __('app.fields.duration') }}</label>
                        <select id="duration_minutes" name="duration_minutes" class="form-select">
                            @foreach (\App\Models\Reservation::DURATIONS as $duration)
                                <option value="{{ $duration }}" @selected((int) old('duration_minutes', $reservation->duration_minutes ?? 60) === $duration)>{{ $duration }} {{ __('app.common.minutes') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="reservation_date">{{ __('app.fields.date') }}</label>
                        <input type="date" id="reservation_date" name="reservation_date" class="form-control"
                               value="{{ old('reservation_date', optional($reservation->reservation_date)->toDateString()) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="reservation_time">{{ __('app.fields.time') }}</label>
                        <input type="time" id="reservation_time" name="reservation_time" class="form-control"
                               value="{{ old('reservation_time', $reservation->reservation_time ? substr($reservation->reservation_time, 0, 5) : '') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="table_type">{{ __('app.reservations.table_type') }}</label>
                        <select id="table_type" name="table_type" class="form-select">
                            <option value="">{{ __('app.reservations.any_table') }}</option>
                            @foreach (\App\Models\RestaurantTable::TYPES as $type)
                                <option value="{{ $type }}" @selected(old('table_type') === $type)>{{ __('app.type.'.$type) }}</option>
                            @endforeach
                        </select>
                        <small class="form-hint">{{ __('app.reservations.auto_assign_hint') }}</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="table_id">{{ __('app.fields.table') }}</label>
                        <select id="table_id" name="table_id" class="form-select">
                            <option value="">{{ __('app.reservations.auto_assign') }}</option>
                            @foreach ($tables as $table)
                                <option value="{{ $table->id }}" @selected((string) old('table_id', $reservation->table_id) === (string) $table->id)>
                                    {{ $table->table_number }} · {{ __('app.type.'.$table->type) }} · {{ $table->max_members }} {{ __('app.fields.guests') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="special_occasion">{{ __('app.fields.special_occasion') }}</label>
                        <select id="special_occasion" name="special_occasion" class="form-select">
                            @foreach (\App\Models\Reservation::OCCASIONS as $occasion)
                                <option value="{{ $occasion }}" @selected(old('special_occasion', $reservation->special_occasion ?? 'none') === $occasion)>{{ __('app.occasion.'.$occasion) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="notes">{{ __('app.fields.notes') }}</label>
                        <textarea id="notes" name="notes" class="form-control" rows="2" maxlength="500">{{ old('notes', $reservation->notes) }}</textarea>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary">{{ __('app.actions.save') }}</button>
                    <a href="{{ route('waiter.reservations.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
