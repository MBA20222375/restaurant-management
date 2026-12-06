@extends('layouts.app')

@section('title', __('app.bills.title'))
@section('pretitle', __('app.nav.cashier'))

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-end w-100">
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.bill.'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.payment_method') }}</label>
                    <select name="method" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($methods as $method)
                            <option value="{{ $method }}" @selected(request('method') === $method)>{{ __('app.payment.'.$method) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.waiter') }}</label>
                    <select name="waiter" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($waiters as $waiter)
                            <option value="{{ $waiter->id }}" @selected((string) request('waiter') === (string) $waiter->id)>{{ $waiter->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.from') }}</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.to') }}</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-outline-secondary w-100">{{ __('app.actions.filter') }}</button>
                    <a href="{{ route('cashier.bills.index') }}" class="btn btn-ghost-secondary">{{ __('app.actions.reset') }}</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.bill_number') }}</th>
                    <th>{{ __('app.fields.order_number') }}</th>
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.customer_name') }}</th>
                    <th class="text-end">{{ __('app.common.total') }}</th>
                    <th>{{ __('app.fields.payment_method') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th>{{ __('app.fields.created_at') }}</th>
                    <th class="text-end"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($bills as $bill)
                    <tr>
                        <td class="small-mono">{{ $bill->bill_number }}</td>
                        <td class="small-mono">{{ $bill->order?->order_number }}</td>
                        <td>{{ $bill->order?->table?->table_number ?? '—' }}</td>
                        <td>{{ $bill->order?->customer_name }}</td>
                        <td class="text-end fw-bold">{{ money($bill->grand_total) }}</td>
                        <td>{{ $bill->payment_method ? __('app.payment.'.$bill->payment_method) : '—' }}</td>
                        <td><x-status-badge :status="$bill->status" group="bill" /></td>
                        <td class="small text-secondary">{{ $bill->created_at->format('d M H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('cashier.bills.show', $bill) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="eye" size="16" /></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($bills->hasPages())
            <div class="card-footer">{{ $bills->links() }}</div>
        @endif
    </div>
@endsection
