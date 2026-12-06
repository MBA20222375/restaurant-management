@extends('layouts.app')

@section('title', __('app.reports.tables'))
@section('pretitle', __('app.nav.reports'))

@section('actions')
    <a href="{{ route('admin.reports.export', ['type' => 'tables', 'format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-secondary">CSV</a>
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
                <div>
                    <label class="form-label small">{{ __('app.fields.type') }}</label>
                    <select name="type" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach (\App\Models\RestaurantTable::TYPES as $type)
                            <option value="{{ $type }}" @selected(request('type') === $type)>{{ __('app.type.'.$type) }}</option>
                        @endforeach
                    </select>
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
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.type') }}</th>
                    <th class="text-center">{{ __('app.reports.sessions') }}</th>
                    <th class="text-center">{{ __('app.reports.hours_occupied') }}</th>
                    <th class="text-center">{{ __('app.reports.average_duration') }}</th>
                    <th class="text-end">{{ __('app.reports.chart_revenue') }}</th>
                    <th style="width:180px">{{ __('app.reports.utilization') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="fw-bold">{{ $row->table->table_number }}</td>
                        <td>{{ __('app.type.'.$row->table->type) }}</td>
                        <td class="text-center">{{ $row->sessions }}</td>
                        <td class="text-center">{{ $row->hours }}</td>
                        <td class="text-center">{{ $row->average_minutes }} {{ __('app.common.minutes') }}</td>
                        <td class="text-end">{{ money($row->revenue) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:6px">
                                    <div class="progress-bar" style="width: {{ $row->utilization }}%"></div>
                                </div>
                                <span class="small text-secondary">{{ $row->utilization }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
