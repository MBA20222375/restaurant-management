@extends('layouts.app')

@section('title', __('app.kitchen.history'))
@section('pretitle', __('app.nav.kitchen'))

@section('actions')
    <a href="{{ route('kitchen.index') }}" class="btn btn-outline-secondary">{{ __('app.kitchen.display') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.order_number') }}</th>
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.items') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th>{{ __('app.fields.updated_at') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="small-mono">{{ $order->order_number }}</td>
                        <td>{{ $order->table?->table_number ?? '—' }}</td>
                        <td class="small text-secondary">
                            {{ $order->items->map(fn ($item) => $item->quantity.'× '.$item->name)->implode(', ') }}
                        </td>
                        <td><x-status-badge :status="$order->status" group="order" /></td>
                        <td class="small text-secondary">{{ $order->updated_at->format('H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
