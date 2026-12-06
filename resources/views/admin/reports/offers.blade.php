@extends('layouts.app')

@section('title', __('app.reports.offers'))
@section('pretitle', __('app.nav.reports'))

@section('actions')
    <a href="{{ route('admin.reports.export', ['type' => 'offers', 'format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-secondary">CSV</a>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                <div>
                    <label class="form-label small">{{ __('app.reports.from') }}</label>
                    <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
                </div>
                <div>
                    <label class="form-label small">{{ __('app.reports.to') }}</label>
                    <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
                </div>
                <button class="btn btn-primary">{{ __('app.actions.show') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.reports.offer') }}</th>
                    <th>{{ __('app.fields.discount') }}</th>
                    <th class="text-center">{{ __('app.reports.items_linked') }}</th>
                    <th class="text-center">{{ __('app.reports.times_used') }}</th>
                    <th class="text-center">{{ __('app.reports.quantity_sold') }}</th>
                    <th class="text-end">{{ __('app.reports.discount_given') }}</th>
                    <th class="text-end">{{ __('app.reports.revenue_from_offer') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $row->offer->name }}</div>
                            <x-status-badge :status="$row->offer->statusKey()" group="offer" />
                        </td>
                        <td>{{ $row->offer->discountLabel() }}</td>
                        <td class="text-center">{{ $row->items_count }}</td>
                        <td class="text-center">{{ $row->uses }}</td>
                        <td class="text-center">{{ $row->quantity }}</td>
                        <td class="text-end">{{ money($row->discount) }}</td>
                        <td class="text-end fw-bold">{{ money($row->revenue) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
