@extends('layouts.app')

@section('title', __('app.fields.bill_number').' '.$bill->bill_number)
@section('pretitle', __('app.bills.title'))

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $bill->bill_number }}</h3>
                    <div class="card-actions"><x-status-badge :status="$bill->status" group="bill" /></div>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="h2 mb-0">{{ setting('restaurant_name') }}</div>
                        <div class="text-secondary small">{{ setting('restaurant_address') }}</div>
                        <div class="text-secondary small">{{ setting('restaurant_phone') }}</div>
                    </div>

                    <table class="table">
                        <tbody>
                        @foreach ($bill->order?->items ?? [] as $item)
                            <tr>
                                <td>{{ $item->quantity }} × {{ $item->name }}</td>
                                <td class="text-end">{{ money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>

                    <div class="border-top pt-2">
                        <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.subtotal') }}</span><span>{{ money($bill->subtotal) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.discount') }}</span><span>-{{ money($bill->discount_total) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.tax') }} ({{ rtrim(rtrim(number_format((float) setting('tax_percentage', 0), 2), '0'), '.') }}%)</span><span>{{ money($bill->tax_total) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.service_charge') }}</span><span>{{ money($bill->service_total) }}</span></div>
                        <div class="d-flex justify-content-between h2 mt-2"><span>{{ __('app.common.total') }}</span><span>{{ money($bill->grand_total) }}</span></div>
                    </div>

                    @if ($bill->paid_at)
                        <div class="text-center text-secondary small mt-3">
                            {{ __('app.bills.paid_at') }}: {{ $bill->paid_at->format('d M Y H:i') }} · {{ __('app.payment.'.$bill->payment_method) }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.common.details') }}</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-secondary">{{ __('app.fields.order_number') }}</dt>
                        <dd class="col-7"><a href="{{ route('admin.orders.show', $bill->order) }}" class="small-mono">{{ $bill->order?->order_number }}</a></dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.table') }}</dt><dd class="col-7">{{ $bill->order?->table?->table_number ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.customer_name') }}</dt><dd class="col-7">{{ $bill->order?->customer_name }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.cashier') }}</dt><dd class="col-7">{{ $bill->cashier?->name ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.created_at') }}</dt><dd class="col-7">{{ $bill->created_at->format('d M Y H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
