@extends('layouts.app')

@section('title', __('app.offers.title'))
@section('pretitle', __('app.nav.menu_management'))

@section('actions')
    <a href="{{ route('admin.offers.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.offers.new_offer') }}
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="d-flex gap-2 align-items-center">
                <select name="status" class="form-select w-auto">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach (['active', 'inactive', 'expired'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.offer.'.$status) }}</option>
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
                    <th>{{ __('app.fields.discount') }}</th>
                    <th>{{ __('app.fields.items') }}</th>
                    <th>{{ __('app.reports.period') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($offers as $offer)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $offer->name }}</div>
                            <div class="text-secondary small">{{ $offer->description }}</div>
                        </td>
                        <td>{{ $offer->discountLabel() }} <span class="text-secondary small">({{ __('app.type.'.$offer->discount_type) }})</span></td>
                        <td>{{ $offer->menu_items_count }}</td>
                        <td class="small">
                            {{ $offer->start_date->format('d M') }} – {{ $offer->end_date->format('d M Y') }}
                            @if ($offer->start_time)
                                <div class="text-secondary">{{ substr($offer->start_time, 0, 5) }} – {{ substr($offer->end_time, 0, 5) }}</div>
                            @endif
                        </td>
                        <td><x-status-badge :status="$offer->statusKey()" group="offer" /></td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.offers.toggle', $offer) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-ghost-secondary" title="{{ __('app.actions.toggle') }}">
                                    <x-icon name="refresh" size="16" />
                                </button>
                            </form>
                            <a href="{{ route('admin.offers.edit', $offer) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="edit" size="16" /></a>
                            <form method="POST" action="{{ route('admin.offers.destroy', $offer) }}" class="d-inline"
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

        @if ($offers->hasPages())
            <div class="card-footer">{{ $offers->links() }}</div>
        @endif
    </div>
@endsection
