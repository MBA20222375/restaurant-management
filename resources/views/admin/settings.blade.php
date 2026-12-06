@extends('layouts.app')

@section('title', __('app.settings.title'))
@section('pretitle', __('app.nav.system'))

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ __('app.settings.general') }}</h3></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="restaurant_name">{{ __('app.fields.restaurant_name') }}</label>
                                <input type="text" id="restaurant_name" name="restaurant_name" value="{{ old('restaurant_name', setting('restaurant_name')) }}" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="restaurant_name_ar">{{ __('app.fields.restaurant_name_ar') }}</label>
                                <input type="text" id="restaurant_name_ar" name="restaurant_name_ar" value="{{ old('restaurant_name_ar', setting('restaurant_name_ar')) }}" class="form-control" dir="rtl">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="restaurant_phone">{{ __('app.fields.phone') }}</label>
                                <input type="text" id="restaurant_phone" name="restaurant_phone" value="{{ old('restaurant_phone', setting('restaurant_phone')) }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="restaurant_address">{{ __('app.fields.address') }}</label>
                                <input type="text" id="restaurant_address" name="restaurant_address" value="{{ old('restaurant_address', setting('restaurant_address')) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="currency">{{ __('app.fields.currency') }}</label>
                                <input type="text" id="currency" name="currency" value="{{ old('currency', setting('currency')) }}" class="form-control" maxlength="10" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="currency_symbol">{{ __('app.fields.currency_symbol') }}</label>
                                <input type="text" id="currency_symbol" name="currency_symbol" value="{{ old('currency_symbol', setting('currency_symbol')) }}" class="form-control" maxlength="10">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ __('app.settings.billing') }}</h3></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="tax_percentage">{{ __('app.fields.tax_percentage') }}</label>
                                <input type="number" step="0.01" min="0" max="100" id="tax_percentage" name="tax_percentage" value="{{ old('tax_percentage', setting('tax_percentage')) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="service_charge_percentage">{{ __('app.fields.service_charge_percentage') }}</label>
                                <input type="number" step="0.01" min="0" max="100" id="service_charge_percentage" name="service_charge_percentage" value="{{ old('service_charge_percentage', setting('service_charge_percentage')) }}" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="delivery_fee">{{ __('app.fields.delivery_fee') }}</label>
                                <input type="number" step="0.01" min="0" id="delivery_fee" name="delivery_fee" value="{{ old('delivery_fee', setting('delivery_fee')) }}" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header"><h3 class="card-title">{{ __('app.settings.hours') }}</h3></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="opening_time">{{ __('app.fields.opening_time') }}</label>
                                <input type="time" id="opening_time" name="opening_time" value="{{ old('opening_time', substr((string) setting('opening_time'), 0, 5)) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="closing_time">{{ __('app.fields.closing_time') }}</label>
                                <input type="time" id="closing_time" name="closing_time" value="{{ old('closing_time', substr((string) setting('closing_time'), 0, 5)) }}" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
            </div>
        </div>
    </form>
@endsection
