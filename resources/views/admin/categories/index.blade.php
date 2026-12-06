@extends('layouts.app')

@section('title', __('app.menu.categories_title'))
@section('pretitle', __('app.nav.menu_management'))

@section('actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.menu.new_category') }}
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <select name="section" class="form-select w-auto">
                    <option value="">{{ __('app.menu.filter_by_section') }}</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected((string) request('section') === (string) $section->id)>{{ $section->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.name') }}</th>
                    <th>{{ __('app.fields.section') }}</th>
                    <th>{{ __('app.fields.subcategories') }}</th>
                    <th>{{ __('app.fields.items') }}</th>
                    <th>{{ __('app.fields.display_order') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $category->name }}</div>
                            @if ($category->name_ar)<div class="text-secondary small" dir="rtl">{{ $category->name_ar }}</div>@endif
                        </td>
                        <td>{{ $category->section?->name }}</td>
                        <td>{{ $category->subcategories_count }}</td>
                        <td>{{ $category->menu_items_count }}</td>
                        <td>{{ $category->display_order }}</td>
                        <td>
                            @if ($category->is_active)
                                <span class="badge bg-green-lt text-green">{{ __('app.status.active') }}</span>
                            @else
                                <span class="badge bg-secondary-lt">{{ __('app.status.inactive') }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.categories.move', $category) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button class="btn btn-sm btn-ghost-secondary"><x-icon name="arrow-up" size="16" /></button>
                            </form>
                            <form method="POST" action="{{ route('admin.categories.move', $category) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button class="btn btn-sm btn-ghost-secondary"><x-icon name="arrow-down" size="16" /></button>
                            </form>
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="edit" size="16" /></a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline"
                                  onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost-danger"><x-icon name="trash" size="16" /></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="card-footer">{{ $categories->links() }}</div>
        @endif
    </div>
@endsection
