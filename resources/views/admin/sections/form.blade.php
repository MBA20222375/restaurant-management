@extends('layouts.app')

@section('title', $section->exists ? __('app.menu.edit_section') : __('app.menu.new_section'))
@section('pretitle', __('app.menu.sections_title'))

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $section->exists ? route('admin.sections.update', $section) : route('admin.sections.store') }}">
                @csrf
                @if ($section->exists) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">{{ __('app.fields.name') }}</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $section->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_ar">{{ __('app.fields.name_ar') }}</label>
                        <input type="text" id="name_ar" name="name_ar" value="{{ old('name_ar', $section->name_ar) }}" class="form-control" dir="rtl">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="description">{{ __('app.fields.description') }}</label>
                        <input type="text" id="description" name="description" value="{{ old('description', $section->description) }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="display_order">{{ __('app.fields.display_order') }}</label>
                        <input type="number" id="display_order" name="display_order" value="{{ old('display_order', $section->display_order) }}" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <label class="form-check">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $section->is_active ?? true))>
                            <span class="form-check-label">{{ __('app.status.active') }}</span>
                        </label>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
                    <a href="{{ route('admin.sections.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
