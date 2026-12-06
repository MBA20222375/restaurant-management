@extends('layouts.app')

@section('title', $item->exists ? __('app.menu.edit_item') : __('app.menu.new_item'))
@section('pretitle', __('app.menu.items_title'))

@php
    $currentSubcategory = $item->subcategory;
    $currentCategory = $currentSubcategory?->category;
    $currentSection = $currentCategory?->section_id ?? ($sections->first()->id ?? null);
@endphp

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data"
                  action="{{ $item->exists ? route('admin.items.update', $item) : route('admin.items.store') }}">
                @csrf
                @if ($item->exists) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="section_id">{{ __('app.fields.section') }}</label>
                        <select id="section_id" class="form-select" data-selected="{{ $currentSection }}">
                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="category_id">{{ __('app.fields.category') }}</label>
                        <select id="category_id" class="form-select" data-selected="{{ $currentCategory?->id }}">
                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="subcategory_id">{{ __('app.fields.subcategory') }}</label>
                        <select id="subcategory_id" name="subcategory_id" class="form-select" data-selected="{{ $item->subcategory_id }}" required>
                            <option value="">{{ __('app.common.select_placeholder') }}</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="name">{{ __('app.fields.name') }}</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $item->name) }}" class="form-control" maxlength="200" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_ar">{{ __('app.fields.name_ar') }}</label>
                        <input type="text" id="name_ar" name="name_ar" value="{{ old('name_ar', $item->name_ar) }}" class="form-control" dir="rtl" maxlength="200">
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="description">{{ __('app.fields.description') }}</label>
                        <textarea id="description" name="description" class="form-control" rows="2" maxlength="500">{{ old('description', $item->description) }}</textarea>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="price">{{ __('app.fields.price') }}</label>
                        <input type="number" step="0.01" min="0" id="price" name="price" value="{{ old('price', $item->price) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="prep_time_minutes">{{ __('app.fields.prep_time') }}</label>
                        <input type="number" min="0" max="240" id="prep_time_minutes" name="prep_time_minutes" value="{{ old('prep_time_minutes', $item->prep_time_minutes ?? 10) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="availability">{{ __('app.fields.availability') }}</label>
                        <select id="availability" name="availability" class="form-select" required>
                            <option value="available" @selected(old('availability', $item->availability) === 'available')>{{ __('app.status.availability.available') }}</option>
                            <option value="out_of_stock" @selected(old('availability', $item->availability) === 'out_of_stock')>{{ __('app.status.availability.out_of_stock') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="image">{{ __('app.fields.image') }}</label>
                        <input type="file" id="image" name="image" accept="image/png,image/jpeg" class="form-control" @if (! $item->exists) required @endif>
                        <small class="form-hint">{{ __('app.common.image_hint') }}</small>
                    </div>

                    <div class="col-12">
                        <label class="form-label">{{ __('app.fields.tags') }}</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach (\App\Models\MenuItem::TAGS as $tag)
                                <label class="form-check">
                                    <input type="checkbox" name="tags[]" value="{{ $tag }}" class="form-check-input"
                                           @checked(in_array($tag, old('tags', $item->tags ?? []), true))>
                                    <span class="form-check-label">{{ __('app.tags.'.$tag) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($item->imageUrl())
                        <div class="col-12">
                            <img src="{{ $item->imageUrl() }}" alt="" class="rounded" style="max-height:120px">
                        </div>
                    @endif
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
                    <a href="{{ route('admin.items.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const sectionSelect = document.getElementById('section_id');
        const categorySelect = document.getElementById('category_id');
        const subcategorySelect = document.getElementById('subcategory_id');
        const categoryUrl = @json(route('admin.options.categories'));
        const subcategoryUrl = @json(route('admin.options.subcategories'));

        async function fill(select, url, param, value, placeholder) {
            select.innerHTML = '<option value="">' + placeholder + '</option>';

            if (!value) {
                return;
            }

            const response = await fetch(url + '?' + param + '=' + encodeURIComponent(value), {
                headers: {'Accept': 'application/json'},
            });
            const rows = await response.json();

            rows.forEach(function (row) {
                const option = document.createElement('option');
                option.value = row.id;
                option.textContent = row.name;
                select.appendChild(option);
            });
        }

        async function loadCategories(sectionId, selected) {
            await fill(categorySelect, categoryUrl, 'section_id', sectionId, @json(__('app.common.select_placeholder')));
            if (selected) {
                categorySelect.value = selected;
            }
        }

        async function loadSubcategories(categoryId, selected) {
            await fill(subcategorySelect, subcategoryUrl, 'category_id', categoryId, @json(__('app.common.select_placeholder')));
            if (selected) {
                subcategorySelect.value = selected;
            }
        }

        const initialSection = sectionSelect.dataset.selected;
        const initialCategory = categorySelect.dataset.selected;
        const initialSubcategory = subcategorySelect.dataset.selected;

        if (initialSection) {
            sectionSelect.value = initialSection;
            loadCategories(initialSection, initialCategory).then(function () {
                if (initialCategory) {
                    loadSubcategories(initialCategory, initialSubcategory);
                }
            });
        }

        sectionSelect.addEventListener('change', function () {
            subcategorySelect.innerHTML = '<option value="">' + @json(__('app.common.select_placeholder')) + '</option>';
            loadCategories(this.value, null);
        });

        categorySelect.addEventListener('change', function () {
            loadSubcategories(this.value, null);
        });
    })();
</script>
@endpush
