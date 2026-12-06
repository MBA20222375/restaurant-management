@extends('layouts.app')

@section('title', $table->exists ? __('app.tables.edit_table') : __('app.tables.new_table'))
@section('pretitle', __('app.tables.title'))

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $table->exists ? route('admin.tables.update', $table) : route('admin.tables.store') }}">
                @csrf
                @if ($table->exists) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="table_number">{{ __('app.fields.table_number') }}</label>
                        <input type="text" id="table_number" name="table_number" value="{{ old('table_number', $table->table_number) }}" class="form-control" placeholder="T01 / VIP-1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('app.fields.type') }}</label>
                        <div class="d-flex gap-3 pt-2">
                            @foreach ($types as $type)
                                <label class="form-check">
                                    <input type="radio" name="type" value="{{ $type }}" class="form-check-input"
                                           @checked(old('type', $table->type) === $type)>
                                    <span class="form-check-label">{{ __('app.type.'.$type) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="form-hint">{{ __('app.tables.private_hint') }}</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="status">{{ __('app.fields.status') }}</label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(old('status', $table->status) === $status)>{{ __('app.status.table.'.$status) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="min_members">{{ __('app.fields.min_members') }}</label>
                        <input type="number" min="1" max="50" id="min_members" name="min_members" value="{{ old('min_members', $table->min_members) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="max_members">{{ __('app.fields.max_members') }}</label>
                        <input type="number" min="1" max="50" id="max_members" name="max_members" value="{{ old('max_members', $table->max_members) }}" class="form-control" required>
                        <small class="form-hint">{{ __('app.tables.min_max_error') }}</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="location">{{ __('app.fields.location') }}</label>
                        <input type="text" id="location" name="location" value="{{ old('location', $table->location) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="notes">{{ __('app.fields.notes') }}</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes', $table->notes) }}" class="form-control">
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
                    <a href="{{ route('admin.tables.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
