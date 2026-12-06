@extends('layouts.app')

@section('title', __('app.menu.items_title'))
@section('pretitle', __('app.nav.menu_management'))

@section('actions')
    <a href="{{ route('admin.items.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.menu.new_item') }}
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-end w-100">
                <div class="col-md-3">
                    <label class="form-label small">{{ __('app.fields.section') }}</label>
                    <select name="section" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" @selected((string) request('section') === (string) $section->id)>{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">{{ __('app.fields.category') }}</label>
                    <select name="category" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.availability') }}</label>
                    <select name="availability" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        <option value="available" @selected(request('availability') === 'available')>{{ __('app.status.availability.available') }}</option>
                        <option value="out_of_stock" @selected(request('availability') === 'out_of_stock')>{{ __('app.status.availability.out_of_stock') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.menu.search_by_name') }}</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('app.common.search_placeholder') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-outline-secondary w-100">{{ __('app.actions.filter') }}</button>
                    <a href="{{ route('admin.items.index') }}" class="btn btn-ghost-secondary">{{ __('app.actions.reset') }}</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.image') }}</th>
                    <th>{{ __('app.fields.name') }}</th>
                    <th>{{ __('app.fields.subcategory') }}</th>
                    <th>{{ __('app.fields.category') }}</th>
                    <th>{{ __('app.fields.section') }}</th>
                    <th class="text-end">{{ __('app.fields.price') }}</th>
                    <th>{{ __('app.fields.availability') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td style="width:64px">
                            @if ($item->imageUrl())
                                <img src="{{ $item->imageUrl() }}" alt="" class="rounded" style="width:48px;height:48px;object-fit:cover">
                            @else
                                <span class="avatar avatar-sm rounded bg-secondary-lt">{{ mb_substr($item->name, 0, 1) }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold">{{ $item->name }}</div>
                            @if ($item->name_ar)<div class="text-secondary small" dir="rtl">{{ $item->name_ar }}</div>@endif
                        </td>
                        <td>{{ $item->subcategory?->name }}</td>
                        <td>{{ $item->subcategory?->category?->name }}</td>
                        <td class="text-secondary">{{ $item->subcategory?->category?->section?->name }}</td>
                        <td class="text-end">{{ money($item->price) }}</td>
                        <td><x-status-badge :status="$item->availability" group="availability" /></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.items.edit', $item) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="edit" size="16" /></a>
                            <form method="POST" action="{{ route('admin.items.destroy', $item) }}" class="d-inline"
                                  onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost-danger"><x-icon name="trash" size="16" /></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="card-footer">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
