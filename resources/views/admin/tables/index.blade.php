@extends('layouts.app')

@section('title', __('app.tables.title'))
@section('pretitle', __('app.nav.menu_management'))

@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.tables.qr.sheet') }}" class="btn btn-outline-secondary">
            <x-icon name="qr" class="me-1" />{{ __('app.actions.print_all_qr') }}
        </a>
        <a href="{{ route('admin.tables.create') }}" class="btn btn-primary">
            <x-icon name="plus" class="me-1" />{{ __('app.tables.new_table') }}
        </a>
    </div>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                <div>
                    <label class="form-label small">{{ __('app.tables.filter_type') }}</label>
                    <select name="type" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(request('type') === $type)>{{ __('app.type.'.$type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small">{{ __('app.tables.filter_status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.table.'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('admin.tables.index') }}" class="btn btn-ghost-secondary">{{ __('app.actions.reset') }}</a>
            </form>
        </div>
    </div>

    <div class="row row-cards">
        @forelse ($tables as $table)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card table-card status-{{ $table->status }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="h2 mb-0">{{ $table->table_number }}</div>
                                <div class="text-secondary small">{{ __('app.type.'.$table->type) }}</div>
                            </div>
                            <x-status-badge :status="$table->status" group="table" />
                        </div>

                        <div class="mt-3 small text-secondary">
                            <div>{{ __('app.tables.capacity') }}: {{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}</div>
                            @if ($table->location)<div>{{ $table->location }}</div>@endif
                        </div>

                        <div class="mt-3 d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.tables.qr', $table) }}" class="btn btn-sm btn-outline-secondary">
                                <x-icon name="qr" size="16" class="me-1" />{{ __('app.actions.view_qr') }}
                            </a>
                            <a href="{{ route('admin.tables.edit', $table) }}" class="btn btn-sm btn-ghost-secondary">
                                <x-icon name="edit" size="16" />
                            </a>
                            <form method="POST" action="{{ route('admin.tables.destroy', $table) }}"
                                  onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost-danger"><x-icon name="trash" size="16" /></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="empty-state">{{ __('app.common.no_data') }}</div></div>
        @endforelse
    </div>
@endsection
