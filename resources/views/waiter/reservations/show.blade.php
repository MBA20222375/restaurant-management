@extends('layouts.app')

@section('title', $reservation->reservation_number)
@section('pretitle', __('app.reservations.title'))

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $reservation->reservation_number }}</h3>
                    <div class="card-actions"><x-status-badge :status="$reservation->status" group="reservation" /></div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-secondary">{{ __('app.fields.customer_name') }}</dt><dd class="col-7">{{ $reservation->customer_name }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.phone') }}</dt><dd class="col-7">{{ $reservation->customer_phone }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.date') }}</dt><dd class="col-7">{{ $reservation->reservation_date->format('d M Y') }} · {{ substr($reservation->reservation_time, 0, 5) }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.duration') }}</dt><dd class="col-7">{{ $reservation->duration_minutes }} {{ __('app.common.minutes') }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.guests') }}</dt><dd class="col-7">{{ $reservation->guests }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.table') }}</dt><dd class="col-7">{{ $reservation->table?->table_number ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.type') }}</dt><dd class="col-7">{{ __('app.type.'.$reservation->type) }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.special_occasion') }}</dt><dd class="col-7">{{ __('app.occasion.'.($reservation->special_occasion ?? 'none')) }}</dd>
                        @if ($reservation->notes)
                            <dt class="col-5 text-secondary">{{ __('app.fields.notes') }}</dt><dd class="col-7">{{ $reservation->notes }}</dd>
                        @endif
                        <dt class="col-5 text-secondary">{{ __('app.reservations.created_by') }}</dt><dd class="col-7">{{ $reservation->creator?->name ?? '—' }}</dd>
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2">
                    @if ($reservation->status === 'confirmed')
                        <form method="POST" action="{{ route('waiter.reservations.arrive', $reservation) }}">
                            @csrf
                            <button class="btn btn-success">{{ __('app.reservations.mark_arrived') }}</button>
                        </form>
                    @endif
                    <a href="{{ route('waiter.reservations.edit', $reservation) }}" class="btn btn-outline-secondary">{{ __('app.actions.edit') }}</a>
                    @if (in_array($reservation->status, ['confirmed', 'arrived']))
                        <form method="POST" action="{{ route('waiter.reservations.cancel', $reservation) }}"
                              onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                            @csrf
                            <button class="btn btn-outline-danger">{{ __('app.actions.cancel_order') }}</button>
                        </form>
                        <form method="POST" action="{{ route('waiter.reservations.no-show', $reservation) }}">
                            @csrf
                            <button class="btn btn-outline-warning">{{ __('app.reservations.no_show') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reservations.available_tables') }}</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($availableTables as $table)
                        <div class="list-group-item d-flex justify-content-between">
                            <span class="fw-bold">{{ $table->table_number }}</span>
                            <span class="text-secondary small">{{ __('app.type.'.$table->type) }} · {{ $table->max_members }} {{ __('app.fields.guests') }}</span>
                        </div>
                    @empty
                        <div class="list-group-item text-center text-secondary">{{ __('app.reservations.no_tables') }}</div>
                    @endforelse
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.orders.title') }}</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($reservation->orders as $order)
                        <a href="{{ route('waiter.orders.show', $order) }}" class="list-group-item d-flex justify-content-between">
                            <span class="small-mono">{{ $order->order_number }}</span>
                            <span>{{ money($order->grand_total) }}</span>
                        </a>
                    @empty
                        <div class="list-group-item text-center text-secondary">{{ __('app.common.no_data') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
