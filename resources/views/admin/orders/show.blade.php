@extends('layouts.app')

@section('title', $order->order_number)
@section('pretitle', __('app.orders.title'))

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.orders.order_summary') }}</h3>
                    <div class="card-actions"><x-status-badge :status="$order->status" group="order" /></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <thead>
                        <tr>
                            <th>{{ __('app.fields.item') }}</th>
                            <th class="text-center">{{ __('app.fields.quantity') }}</th>
                            <th class="text-end">{{ __('app.fields.price') }}</th>
                            <th class="text-end">{{ __('app.fields.discount') }}</th>
                            <th class="text-end">{{ __('app.common.total') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $item->name }}</div>
                                    @if ($item->special_instructions)
                                        <div class="text-secondary small">{{ $item->special_instructions }}</div>
                                    @endif
                                    @if ($item->offer_name)
                                        <div class="small text-green">{{ $item->offer_name }}</div>
                                    @endif
                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">{{ money($item->unit_price) }}</td>
                                <td class="text-end">{{ $item->discount_amount > 0 ? money($item->discount_amount) : '—' }}</td>
                                <td class="text-end fw-bold">{{ money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">
                    <div class="row justify-content-end">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.subtotal') }}</span><span>{{ money($order->subtotal) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.discount') }}</span><span>-{{ money($order->discount_total) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.tax') }}</span><span>{{ money($order->tax_total) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.service_charge') }}</span><span>{{ money($order->service_total) }}</span></div>
                            <div class="d-flex justify-content-between h3 mt-2 mb-0"><span>{{ __('app.fields.grand_total') }}</span><span>{{ money($order->grand_total) }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.common.details') }}</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-secondary">{{ __('app.fields.table') }}</dt><dd class="col-7">{{ $order->table?->table_number ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.customer_name') }}</dt><dd class="col-7">{{ $order->customer_name }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.phone') }}</dt><dd class="col-7">{{ $order->customer_phone ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.guests') }}</dt><dd class="col-7">{{ $order->guests }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.waiter') }}</dt><dd class="col-7">{{ $order->waiter?->name ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.created_at') }}</dt><dd class="col-7">{{ $order->created_at->format('d M Y H:i') }}</dd>
                        @if ($order->placed_at)
                            <dt class="col-5 text-secondary">{{ __('app.orders.placed') }}</dt><dd class="col-7">{{ $order->placed_at->format('H:i') }}</dd>
                        @endif
                        @if ($order->bill)
                            <dt class="col-5 text-secondary">{{ __('app.fields.bill_number') }}</dt>
                            <dd class="col-7"><a href="{{ route('admin.bills.show', $order->bill) }}" class="small-mono">{{ $order->bill->bill_number }}</a></dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
