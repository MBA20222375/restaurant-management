@extends('layouts.app')

@section('title', __('app.reservations.title'))
@section('pretitle', __('app.nav.operations'))

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="date" name="date" value="{{ request('date') }}" class="form-control w-auto">
                <select name="status" class="form-select w-auto">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.reservation.'.$status) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('admin.reservations.index') }}" class="btn btn-ghost-secondary">{{ __('app.actions.reset') }}</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.reservation_number') }}</th>
                    <th>{{ __('app.fields.date') }}</th>
                    <th>{{ __('app.fields.time') }}</th>
                    <th>{{ __('app.fields.customer_name') }}</th>
                    <th>{{ __('app.fields.phone') }}</th>
                    <th class="text-center">{{ __('app.fields.guests') }}</th>
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($reservations as $reservation)
                    <tr>
                        <td class="small-mono">{{ $reservation->reservation_number }}</td>
                        <td>{{ $reservation->reservation_date->format('d M Y') }}</td>
                        <td>{{ substr($reservation->reservation_time, 0, 5) }}</td>
                        <td>
                            <div class="fw-bold">{{ $reservation->customer_name }}</div>
                            @if ($reservation->special_requests)
                                <div class="text-secondary small">{{ $reservation->special_requests }}</div>
                            @endif
                        </td>
                        <td class="small-mono">{{ $reservation->customer_phone }}</td>
                        <td class="text-center">{{ $reservation->guests }}</td>
                        <td>{{ $reservation->table?->table_number ?? '—' }}</td>
                        <td><x-status-badge :status="$reservation->status" group="reservation" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($reservations->hasPages())
            <div class="card-footer">{{ $reservations->links() }}</div>
        @endif
    </div>
@endsection
