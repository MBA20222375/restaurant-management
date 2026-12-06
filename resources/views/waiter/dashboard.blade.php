@extends('layouts.app')

@section('title', __('app.waiter.dashboard'))
@section('pretitle', __('app.nav.my_shift'))

@section('actions')
    <a href="{{ route('waiter.orders.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.orders.new_order') }}
    </a>
@endsection

@section('content')
    <div class="row row-cards mb-3">
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.tables.available_now') }}</div>
                <div class="h1 mb-0">{{ $availableTables->count() }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.orders.my_active_orders') }}</div>
                <div class="h1 mb-0">{{ $myOrders->count() }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.waiter.open_calls') }}</div>
                <div class="h1 mb-0">{{ $calls->count() }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.reservations.today') }}</div>
                <div class="h1 mb-0">{{ $reservationsToday->count() }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.orders.my_active_orders') }}</h3>
                    <div class="card-actions"><a href="{{ route('waiter.orders.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.view_all') }}</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>{{ __('app.fields.order_number') }}</th><th>{{ __('app.fields.table') }}</th><th class="text-end">{{ __('app.common.total') }}</th><th>{{ __('app.fields.status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($myOrders as $order)
                            <tr>
                                <td class="small-mono">{{ $order->order_number }}</td>
                                <td>{{ $order->table?->table_number ?? '—' }}</td>
                                <td class="text-end">{{ money($order->grand_total) }}</td>
                                <td><x-status-badge :status="$order->status" group="order" /></td>
                                <td class="text-end"><a href="{{ route('waiter.orders.show', $order) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="eye" size="16" /></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.tables.title') }}</h3></div>
                <div class="card-body">
                    <div class="row row-cards">
                        @foreach ($availableTables as $table)
                            <div class="col-6 col-md-4">
                                <div class="card card-sm">
                                    <div class="card-body text-center">
                                        <div class="h2 mb-0">{{ $table->table_number }}</div>
                                        <div class="text-secondary small">{{ __('app.type.'.$table->type) }}</div>
                                        <div class="text-secondary small">{{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}</div>
                                        <a href="{{ route('waiter.orders.create') }}" class="btn btn-sm btn-outline-primary mt-2">{{ __('app.orders.new_order') }}</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.waiter.calls') }}</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($calls as $call)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">{{ $call->table?->table_number }}</div>
                                <div class="text-secondary small">{{ $call->created_at->diffForHumans() }}</div>
                            </div>
                            <x-status-badge :status="$call->status" group="call" />
                        </div>
                    @empty
                        <div class="list-group-item text-center text-secondary">{{ __('app.common.no_data') }}</div>
                    @endforelse
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.reservations.today') }}</h3>
                    <div class="card-actions"><a href="{{ route('waiter.reservations.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.view_all') }}</a></div>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($reservationsToday as $reservation)
                        <a href="{{ route('waiter.reservations.show', $reservation) }}" class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">{{ substr($reservation->reservation_time, 0, 5) }} · {{ $reservation->customer_name }}</div>
                                <div class="text-secondary small">{{ __('app.fields.table') }}: {{ $reservation->table?->table_number ?? '—' }} · {{ $reservation->guests }} {{ __('app.fields.guests') }}</div>
                            </div>
                            <x-status-badge :status="$reservation->status" group="reservation" />
                        </a>
                    @empty
                        <div class="list-group-item text-center text-secondary">{{ __('app.common.no_data') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
