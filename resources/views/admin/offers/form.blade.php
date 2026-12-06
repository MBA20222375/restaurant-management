@extends('layouts.app')

@section('title', $offer->exists ? __('app.offers.edit_offer') : __('app.offers.new_offer'))
@section('pretitle', __('app.offers.title'))

@php
    $selectedItems = old('items', $offer->menuItems->pluck('id')->all());
    $selectedDays = array_map('intval', old('days', $offer->days ?? []));
@endphp

@section('content')
    <form method="POST" action="{{ $offer->exists ? route('admin.offers.update', $offer) : route('admin.offers.store') }}">
        @csrf
        @if ($offer->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ __('app.offers.new_offer') }}</h3></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="name">{{ __('app.fields.name') }}</label>
                                <input type="text" id="name" name="name" value="{{ old('name', $offer->name) }}" class="form-control" maxlength="100" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="description">{{ __('app.fields.description') }}</label>
                                <textarea id="description" name="description" class="form-control" rows="2" maxlength="500">{{ old('description', $offer->description) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="discount_type">{{ __('app.fields.discount_type') }}</label>
                                <select id="discount_type" name="discount_type" class="form-select" required>
                                    @foreach (['percentage', 'fixed'] as $type)
                                        <option value="{{ $type }}" @selected(old('discount_type', $offer->discount_type) === $type)>{{ __('app.type.'.$type) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="discount_value">{{ __('app.fields.discount_value') }}</label>
                                <input type="number" step="0.01" min="0.01" id="discount_value" name="discount_value" value="{{ old('discount_value', $offer->discount_value) }}" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="start_date">{{ __('app.fields.start_date') }}</label>
                                <input type="date" id="start_date" name="start_date" value="{{ old('start_date', optional($offer->start_date)->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="end_date">{{ __('app.fields.end_date') }}</label>
                                <input type="date" id="end_date" name="end_date" value="{{ old('end_date', optional($offer->end_date)->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="start_time">{{ __('app.fields.start_time') }}</label>
                                <input type="time" id="start_time" name="start_time" value="{{ old('start_time', $offer->start_time ? substr($offer->start_time, 0, 5) : '') }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="end_time">{{ __('app.fields.end_time') }}</label>
                                <input type="time" id="end_time" name="end_time" value="{{ old('end_time', $offer->end_time ? substr($offer->end_time, 0, 5) : '') }}" class="form-control">
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('app.fields.days') }}</label>
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach (__('app.days.short') as $dayNumber => $dayLabel)
                                        <label class="form-check">
                                            <input type="checkbox" name="days[]" value="{{ $dayNumber }}" class="form-check-input"
                                                   @checked(in_array((int) $dayNumber, $selectedDays, true))>
                                            <span class="form-check-label">{{ $dayLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <small class="form-hint">{{ __('app.offers.any_day_hint') }} {{ __('app.offers.any_time_hint') }}</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-check form-switch">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $offer->is_active ?? true))>
                                    <span class="form-check-label">{{ __('app.status.active') }}</span>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="form-check form-switch">
                                    <input type="checkbox" name="display_on_menu" value="1" class="form-check-input" @checked(old('display_on_menu', $offer->display_on_menu ?? true))>
                                    <span class="form-check-label">{{ __('app.fields.display_on_menu') }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ __('app.fields.applicable_items') }}</h3>
                    </div>
                    <div class="card-body">
                        <p class="text-secondary small">{{ __('app.offers.applicable_items_hint') }}</p>
                        <input type="text" id="item-filter" class="form-control mb-2" placeholder="{{ __('app.menu.search_by_name') }}">

                        <div style="max-height:420px; overflow-y:auto" id="item-list">
                            @foreach ($items as $menuItem)
                                <label class="form-check d-flex gap-2 align-items-start item-row" data-name="{{ mb_strtolower($menuItem->name) }}">
                                    <input type="checkbox" name="items[]" value="{{ $menuItem->id }}" class="form-check-input mt-1"
                                           @checked(in_array($menuItem->id, $selectedItems))>
                                    <span class="form-check-label">
                                        <span class="fw-bold">{{ $menuItem->name }}</span>
                                        <span class="text-secondary small d-block">{{ $menuItem->subcategory?->category?->name }} · {{ money($menuItem->price) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
                    <a href="{{ route('admin.offers.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.getElementById('item-filter').addEventListener('input', function () {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#item-list .item-row').forEach(function (row) {
            row.style.display = row.dataset.name.includes(term) ? '' : 'none';
        });
    });
</script>
@endpush
