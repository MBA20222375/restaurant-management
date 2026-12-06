@extends('layouts.app')

@section('title', __('app.dashboard.admin_title'))
@section('pretitle', __('app.nav.dashboard'))

@section('actions')
    <a href="{{ route('waiter.orders.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.orders.new') }}
    </a>
@endsection

@section('content')
    <div class="row row-cards mb-3">
        @foreach ([
            [__('app.dashboard.today_revenue'), money($revenue), 'cash', 'green'],
            [__('app.dashboard.today_orders'), $ordersToday, 'receipt', 'azure'],
            [__('app.dashboard.occupied_tables'), $occupiedTables.' / '.$totalTables, 'table', 'orange'],
            [__('app.dashboard.pending_orders'), $pendingOrders, 'chef', 'red'],
        ] as [$label, $value, $icon, $colour])
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="text-secondary">{{ $label }}</div>
                            <span class="stat-icon bg-{{ $colour }}-lt text-{{ $colour }}"><x-icon :name="$icon" /></span>
                        </div>
                        <div class="stat-value mt-2">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.dashboard.recent_orders') }}</h3>
                    <div class="card-actions">
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.all') }}</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                        <tr>
                            <th>{{ __('app.fields.order_number') }}</th>
                            <th>{{ __('app.fields.table') }}</th>
                            <th>{{ __('app.fields.customer_name') }}</th>
                            <th>{{ __('app.fields.waiter') }}</th>
                            <th class="text-end">{{ __('app.fields.grand_total') }}</th>
                            <th>{{ __('app.fields.status') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="small-mono">{{ $order->order_number }}</a></td>
                                <td>{{ $order->table?->table_number ?? '—' }}</td>
                                <td>{{ $order->customer_name }}</td>
                                <td>{{ $order->waiter?->name ?? '—' }}</td>
                                <td class="text-end">{{ money($order->grand_total) }}</td>
                                <td><x-status-badge :status="$order->status" group="order" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.dashboard.quick_links') }}</h3>
                </div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('admin.users.index') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <x-icon name="users" />{{ __('app.nav.users') }}
                    </a>
                    <a href="{{ route('admin.items.index') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <x-icon name="coffee" />{{ __('app.nav.items') }}
                    </a>
                    <a href="{{ route('admin.tables.index') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <x-icon name="table" />{{ __('app.nav.tables') }}
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <x-icon name="chart" />{{ __('app.nav.reports') }}
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.dashboard.open_calls') }}</h3>
                </div>
                <div class="card-body">
                    @forelse ($calls as $call)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <div class="fw-bold">{{ $call->table?->table_number }}</div>
                                <div class="text-secondary small">{{ $call->note }}</div>
                            </div>
                            <span class="badge bg-orange-lt text-orange">{{ $call->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="text-secondary">{{ __('app.dashboard.no_calls') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
