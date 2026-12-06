@extends('layouts.app')

@section('title', __('app.orders.title'))
@section('pretitle', __('app.nav.operations'))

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
                <input type="text" name="q" value="{{ request('q') }}" class="form-control w-auto" placeholder="{{ __('app.common.search_placeholder') }}">
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.order_number') }}</th>
                    <th>{{ __('app.fields.date') }}</th>
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.customer_name') }}</th>
                    <th>{{ __('app.fields.waiter') }}</th>
                    <th class="text-end">{{ __('app.fields.grand_total') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order) }}" class="small-mono">{{ $order->order_number }}</a></td>
                        <td class="small text-secondary">{{ $order->created_at->format('d M H:i') }}</td>
                        <td>{{ $order->table?->table_number ?? '—' }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->waiter?->name ?? '—' }}</td>
                        <td class="text-end">{{ money($order->grand_total) }}</td>
                        <td><x-status-badge :status="$order->status" group="order" /></td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="eye" size="16" /></a>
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
