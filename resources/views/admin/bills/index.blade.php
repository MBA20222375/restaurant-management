@extends('layouts.app')

@section('title', __('app.bills.title'))
@section('pretitle', __('app.nav.operations'))

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <select name="status" class="form-select w-auto">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.bill.'.$status) }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ request('date') }}" class="form-control w-auto">
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('admin.bills.index') }}" class="btn btn-ghost-secondary">{{ __('app.actions.reset') }}</a>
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
                    <th class="text-end">{{ __('app.fields.grand_total') }}</th>
                    <th>{{ __('app.fields.payment_method') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th>{{ __('app.fields.created_at') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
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
                            <a href="{{ route('admin.bills.show', $bill) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="eye" size="16" /></a>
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
