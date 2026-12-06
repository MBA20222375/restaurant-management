@extends('layouts.app')

@section('title', __('app.reservations.title'))
@section('pretitle', __('app.nav.my_shift'))

@section('actions')
    <a href="{{ route('waiter.reservations.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.reservations.new_reservation') }}
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                @foreach (['today' => 'reservations.today', 'tomorrow' => 'reservations.tomorrow', 'week' => 'reservations.this_week', 'all' => 'common.all'] as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link @if ($dateFilter === $key) active @endif"
                           href="{{ route('waiter.reservations.index', ['date' => $key]) }}">{{ __($label) }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="hidden" name="date" value="{{ $dateFilter }}">
                <select name="status" class="form-select w-auto">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('app.status.reservation.'.$status) }}</option>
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
                    <th>{{ __('app.fields.reservation_number') }}</th>
                    <th>{{ __('app.fields.date') }}</th>
                    <th>{{ __('app.fields.time') }}</th>
                    <th>{{ __('app.fields.customer_name') }}</th>
                    <th class="text-center">{{ __('app.fields.guests') }}</th>
                    <th>{{ __('app.fields.table') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th class="text-end"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($reservations as $reservation)
                    <tr>
                        <td class="small-mono">{{ $reservation->reservation_number }}</td>
                        <td>{{ $reservation->reservation_date->format('d M') }}</td>
                        <td>{{ substr($reservation->reservation_time, 0, 5) }}</td>
                        <td>
                            <div class="fw-bold">{{ $reservation->customer_name }}</div>
                            <div class="text-secondary small">{{ $reservation->customer_phone }}</div>
                        </td>
                        <td class="text-center">{{ $reservation->guests }}</td>
                        <td>{{ $reservation->table?->table_number ?? '—' }}</td>
                        <td><x-status-badge :status="$reservation->status" group="reservation" /></td>
                        <td class="text-end">
                            <a href="{{ route('waiter.reservations.show', $reservation) }}" class="btn btn-sm btn-ghost-secondary"><x-icon name="eye" size="16" /></a>
                        </td>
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
