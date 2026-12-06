@extends('layouts.app')

@section('title', __('app.menu.sections_title'))
@section('pretitle', __('app.nav.menu_management'))

@section('actions')
    <a href="{{ route('admin.sections.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.menu.new_section') }}
    </a>
@endsection

@section('content')
    <p class="text-secondary">{{ __('app.menu.hierarchy_hint') }}</p>

    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.name') }}</th>
                    <th>{{ __('app.fields.description') }}</th>
                    <th>{{ __('app.fields.display_order') }}</th>
                    <th>{{ __('app.fields.categories') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($sections as $section)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $section->name }}</div>
                            @if ($section->name_ar)<div class="text-secondary small" dir="rtl">{{ $section->name_ar }}</div>@endif
                        </td>
                        <td class="text-secondary">{{ $section->description ?? '—' }}</td>
                        <td>{{ $section->display_order }}</td>
                        <td>{{ $section->categories_count }}</td>
                        <td>
                            @if ($section->is_active)
                                <span class="badge bg-green-lt text-green">{{ __('app.status.active') }}</span>
                            @else
                                <span class="badge bg-secondary-lt">{{ __('app.status.inactive') }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.sections.move', $section) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button class="btn btn-sm btn-ghost-secondary" title="{{ __('app.actions.move_up') }}"><x-icon name="arrow-up" size="16" /></button>
                            </form>
                            <form method="POST" action="{{ route('admin.sections.move', $section) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button class="btn btn-sm btn-ghost-secondary" title="{{ __('app.actions.move_down') }}"><x-icon name="arrow-down" size="16" /></button>
                            </form>
                            <a href="{{ route('admin.sections.edit', $section) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="edit" size="16" /></a>
                            <form method="POST" action="{{ route('admin.sections.destroy', $section) }}" class="d-inline"
                                  onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost-danger"><x-icon name="trash" size="16" /></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
