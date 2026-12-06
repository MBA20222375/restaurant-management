@extends('layouts.app')

@section('title', __('app.orders.title'))
@section('pretitle', __('app.nav.my_shift'))

@section('actions')
    <a href="{{ route('waiter.orders.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.orders.new_order') }}
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <select name="status" class="form-select w-auto">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.order.'.$status) }}</option>
                    @endforeach
                </select>
                <label class="form-check mb-0">
                    <input type="checkbox" name="all" value="1" class="form-check-input" @checked(request()->boolean('all')) onchange="this.form.submit()">
                    <span class="form-check-label">{{ __('app.orders.all_waiters') }}</span>
                </label>
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.order_number') }}</th>
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.customer_name') }}</th>
                    <th class="text-center">{{ __('app.fields.guests') }}</th>
                    <th class="text-end">{{ __('app.common.total') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th>{{ __('app.fields.created_at') }}</th>
                    <th class="text-end"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="small-mono">{{ $order->order_number }}</td>
                        <td>{{ $order->table?->table_number ?? '—' }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td class="text-center">{{ $order->guests }}</td>
                        <td class="text-end">{{ money($order->grand_total) }}</td>
                        <td><x-status-badge :status="$order->status" group="order" /></td>
                        <td class="small text-secondary">{{ $order->created_at->format('d M H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('waiter.orders.show', $order) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="eye" size="16" /></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="card-footer">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
