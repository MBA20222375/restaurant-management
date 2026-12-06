@extends('layouts.app')

@section('title', $category->exists ? __('app.menu.edit_category') : __('app.menu.new_category'))
@section('pretitle', __('app.menu.categories_title'))

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
                @csrf
                @if ($category->exists) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="section_id">{{ __('app.fields.section') }}</label>
                        <select id="section_id" name="section_id" class="form-select" required>
                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((string) old('section_id', $category->section_id) === (string) $section->id)>{{ $section->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name">{{ __('app.fields.name') }}</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $category->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_ar">{{ __('app.fields.name_ar') }}</label>
                        <input type="text" id="name_ar" name="name_ar" value="{{ old('name_ar', $category->name_ar) }}" class="form-control" dir="rtl">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="description">{{ __('app.fields.description') }}</label>
                        <input type="text" id="description" name="description" value="{{ old('description', $category->description) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="display_order">{{ __('app.fields.display_order') }}</label>
                        <input type="number" id="display_order" name="display_order" value="{{ old('display_order', $category->display_order) }}" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <label class="form-check">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $category->is_active ?? true))>
                            <span class="form-check-label">{{ __('app.status.active') }}</span>
                        </label>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
