@extends('layouts.app')

@section('title', __('app.tables.title'))
@section('pretitle', __('app.nav.my_shift'))

@section('content')
    <div class="row row-cards">
        @foreach ($tables as $table)
            @php($order = $activeOrders->get($table->id))
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card table-card status-{{ $table->status }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="h2 mb-0">{{ $table->table_number }}</div>
                                <div class="text-secondary small">{{ __('app.type.'.$table->type) }}</div>
                            </div>
                            <x-status-badge :status="$table->status" group="table" />
                        </div>

                        <div class="text-secondary small mt-2">{{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}</div>

                        @if ($order)
                            <div class="mt-3 small">
                                <div class="fw-bold">{{ $order->order_number }}</div>
                                <div class="text-secondary">{{ $order->customer_name }} · {{ money($order->grand_total) }}</div>
                                <div class="text-secondary">{{ __('app.fields.waiter') }}: {{ $order->waiter?->name ?? '—' }}</div>
                            </div>
                            <a href="{{ route('waiter.orders.show', $order) }}" class="btn btn-sm btn-outline-primary mt-2 w-100">{{ __('app.orders.view_order') }}</a>
                        @else
                            <a href="{{ route('waiter.orders.create') }}" class="btn btn-sm btn-primary mt-3 w-100">{{ __('app.orders.new_order') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
