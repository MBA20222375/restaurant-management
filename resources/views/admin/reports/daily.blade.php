@extends('layouts.app')

@section('title', __('app.reports.daily'))
@section('pretitle', __('app.nav.reports'))

@section('actions')
    <a href="{{ route('admin.reports.export', ['type' => 'daily', 'format' => 'pdf', 'from' => $date->toDateString(), 'to' => $date->toDateString()]) }}" class="btn btn-outline-secondary">
        <x-icon name="download" class="me-1" />PDF
    </a>
    <a href="{{ route('admin.reports.export', ['type' => 'daily', 'format' => 'csv', 'from' => $date->toDateString(), 'to' => $date->toDateString()]) }}" class="btn btn-outline-secondary">
        <x-icon name="download" class="me-1" />CSV
    </a>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="d-flex gap-2 align-items-center">
                <label class="form-label mb-0">{{ __('app.fields.date') }}</label>
                <input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control w-auto">
                <button class="btn btn-primary">{{ __('app.actions.show') }}</button>
            </form>
        </div>
    </div>

    @include('admin.reports._stats')

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.hourly_sales') }}</h3></div>
                <div class="card-body"><canvas id="hourly-chart" height="220"></canvas></div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.payment_breakdown') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <thead><tr><th>{{ __('app.fields.payment_method') }}</th><th class="text-center">{{ __('app.reports.total_orders') }}</th><th class="text-end">{{ __('app.reports.chart_revenue') }}</th></tr></thead>
                        <tbody>
                        @forelse ($payments as $row)
                            <tr>
                                <td>{{ __('app.payment.'.$row->payment_method) }}</td>
                                <td class="text-center">{{ $row->count }}</td>
                                <td class="text-end">{{ money($row->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.top_items') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <tbody>
                        @forelse ($topItems as $row)
                            <tr>
                                <td>{{ $row->name }}</td>
                                <td class="text-center">{{ $row->quantity }}</td>
                                <td class="text-end">{{ money($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.top_waiters') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <tbody>
                        @forelse ($topWaiters as $row)
                            <tr>
                                <td>{{ $row->waiter }}</td>
                                <td class="text-center">{{ $row->orders }}</td>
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
        const labels = @json(array_map(fn ($hour) => sprintf('%02d:00', $hour), array_keys($hourly)));
        const values = @json(array_values($hourly));

        new Chart(document.getElementById('hourly-chart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: @json(__('app.reports.chart_revenue')),
                    data: values,
                    backgroundColor: '#206bc4',
                    borderRadius: 3,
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
