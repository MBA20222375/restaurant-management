@extends('layouts.app')

@section('title', __('app.reports.monthly'))
@section('pretitle', __('app.nav.reports'))

@section('actions')
    <a href="{{ route('admin.reports.export', ['type' => 'daily', 'format' => 'pdf', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-secondary">
        <x-icon name="download" class="me-1" />PDF
    </a>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <select name="month" class="form-select w-auto">
                    @foreach (range(1, 12) as $m)
                        <option value="{{ $m }}" @selected($month === $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
                <select name="year" class="form-select w-auto">
                    @foreach (range(now()->year, now()->year - 3) as $y)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">{{ __('app.actions.show') }}</button>
            </form>
        </div>
    </div>

    @include('admin.reports._stats')

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.reports.daily_trend') }}</h3>
                    <div class="card-actions text-secondary small">
                        {{ __('app.reports.previous_month') }}: {{ money($previous['revenue']) }}
                        @if ($change !== null)
                            <span class="{{ $change >= 0 ? 'text-green' : 'text-red' }}">{{ $change >= 0 ? '+' : '' }}{{ $change }}%</span>
                        @endif
                    </div>
                </div>
                <div class="card-body"><canvas id="trend-chart" height="240"></canvas></div>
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
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.category_sales') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <tbody>
                        @forelse ($categories as $row)
                            <tr>
                                <td>{{ $row->category }}</td>
                                <td class="text-end">{{ money($row->revenue) }}</td>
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
        const labels = @json(array_keys($trend));
        const values = @json(array_values($trend));

        new Chart(document.getElementById('trend-chart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: @json(__('app.reports.chart_revenue')),
                    data: values,
                    borderColor: '#206bc4',
                    backgroundColor: 'rgba(32,107,196,.12)',
                    fill: true,
                    tension: .3,
                }],
            },
            options: {
                plugins: {legend: {display: false}},
                scales: {y: {beginAtZero: true}},
            },
        });
    })();
</script>
@endpush
