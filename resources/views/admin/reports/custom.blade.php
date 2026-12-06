@extends('layouts.app')

@section('title', __('app.reports.custom'))
@section('pretitle', __('app.nav.reports'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">{{ __('app.reports.from') }}</label>
                    <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">{{ __('app.reports.to') }}</label>
                    <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.compare_from') }}</label>
                    <input type="date" name="compare_from" value="{{ optional($compare['from'] ?? null)->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.compare_to') }}</label>
                    <input type="date" name="compare_to" value="{{ optional($compare['to'] ?? null)->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary w-100">{{ __('app.actions.show') }}</button>
                    <a href="{{ route('admin.reports.export', ['type' => 'daily', 'format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-secondary">CSV</a>
                </div>
            </form>
        </div>
    </div>

    @include('admin.reports._stats')

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.daily_trend') }}</h3></div>
                <div class="card-body"><canvas id="custom-trend" height="240"></canvas></div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.top_items') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <thead><tr><th>{{ __('app.reports.item') }}</th><th class="text-center">{{ __('app.reports.times_ordered') }}</th><th class="text-center">{{ __('app.reports.quantity_sold') }}</th><th class="text-end">{{ __('app.reports.chart_revenue') }}</th></tr></thead>
                        <tbody>
                        @foreach ($topItems as $row)
                            <tr>
                                <td>{{ $row->name }}</td>
                                <td class="text-center">{{ $row->orders }}</td>
                                <td class="text-center">{{ $row->quantity }}</td>
                                <td class="text-end">{{ money($row->revenue) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($compare)
                <div class="card mb-3">
                    <div class="card-header"><h3 class="card-title">{{ __('app.reports.comparison') }}</h3></div>
                    <div class="table-responsive">
                        <table class="table card-table">
                            <thead><tr><th></th><th class="text-end">{{ $from->format('d M') }}–{{ $to->format('d M') }}</th><th class="text-end">{{ $compare['from']->format('d M') }}–{{ $compare['to']->format('d M') }}</th></tr></thead>
                            <tbody>
                            <tr><td>{{ __('app.reports.chart_revenue') }}</td><td class="text-end">{{ money($summary['revenue']) }}</td><td class="text-end">{{ money($compare['summary']['revenue']) }}</td></tr>
                            <tr><td>{{ __('app.reports.total_orders') }}</td><td class="text-end">{{ $summary['orders'] }}</td><td class="text-end">{{ $compare['summary']['orders'] }}</td></tr>
                            <tr><td>{{ __('app.reports.average_order') }}</td><td class="text-end">{{ money($summary['average']) }}</td><td class="text-end">{{ money($compare['summary']['average']) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.payment_breakdown') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <tbody>
                        @forelse ($payments as $row)
                            <tr>
                                <td>{{ __('app.payment.'.$row->payment_method) }}</td>
                                <td class="text-center">{{ $row->count }}</td>
                                <td class="text-end">{{ money($row->total) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        new Chart(document.getElementById('custom-trend'), {
            type: 'bar',
            data: {
                labels: @json(array_keys($trend)),
                datasets: [{
                    label: @json(__('app.reports.chart_revenue')),
                    data: @json(array_values($trend)),
                    backgroundColor: '#206bc4',
                    borderRadius: 3,
                }],
            },
            options: {plugins: {legend: {display: false}}, scales: {y: {beginAtZero: true}}},
        });
    })();
</script>
@endpush
