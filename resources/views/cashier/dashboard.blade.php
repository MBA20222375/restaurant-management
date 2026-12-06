@extends('layouts.app')

@section('title', __('app.cashier.dashboard'))
@section('pretitle', __('app.nav.cashier'))

@section('content')
    <div class="row row-cards mb-3">
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.cashier.today_revenue') }}</div>
                <div class="h1 mb-0">{{ money($todayRevenue) }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.cashier.open_bills') }}</div>
                <div class="h1 mb-0">{{ $pendingBills->count() }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('app.cashier.awaiting_billing') }}</div>
                <div class="h1 mb-0">{{ $readyOrders->count() }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.cashier.awaiting_billing') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>{{ __('app.fields.order_number') }}</th><th>{{ __('app.fields.table') }}</th><th class="text-end">{{ __('app.common.total') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($readyOrders as $order)
                            <tr>
                                <td class="small-mono">{{ $order->order_number }}</td>
                                <td>{{ $order->table?->table_number ?? '—' }}</td>
                                <td class="text-end">{{ money($order->grand_total) }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('cashier.bills.store', $order) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-primary">{{ __('app.billing.generate') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.cashier.open_bills') }}</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($pendingBills as $bill)
                        <a href="{{ route('cashier.bills.show', $bill) }}" class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold small-mono">{{ $bill->bill_number }}</div>
                                <div class="text-secondary small">{{ $bill->order?->table?->table_number }} · {{ $bill->order?->customer_name }}</div>
                            </div>
                            <span class="fw-bold">{{ money($bill->grand_total) }}</span>
                        </a>
                    @empty
                        <div class="list-group-item text-center text-secondary">{{ __('app.common.no_data') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.cashier.recent_bills') }}</h3>
                    <div class="card-actions"><a href="{{ route('cashier.bills.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.view_all') }}</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>{{ __('app.fields.bill_number') }}</th><th>{{ __('app.fields.table') }}</th><th class="text-end">{{ __('app.common.total') }}</th><th>{{ __('app.fields.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($recentBills as $bill)
                            <tr>
                                <td><a href="{{ route('cashier.bills.show', $bill) }}" class="small-mono">{{ $bill->bill_number }}</a></td>
                                <td>{{ $bill->order?->table?->table_number ?? '—' }}</td>
                                <td class="text-end">{{ money($bill->grand_total) }}</td>
                                <td><x-status-badge :status="$bill->status" group="bill" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
