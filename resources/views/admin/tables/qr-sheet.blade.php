@extends('layouts.app')

@section('title', __('app.tables.qr_sheet_title'))
@section('pretitle', __('app.tables.title'))

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <x-icon name="print" class="me-1" />{{ __('app.actions.print') }}
    </button>
@endsection

@section('content')
    <p class="text-secondary no-print">{{ __('app.tables.qr_sheet_hint') }}</p>

    <div class="qr-sheet">
        @foreach ($tables as $table)
            <div class="qr-tile qr-sheet-page">
                <div class="qr-title">{{ $table->table_number }}</div>
                <div class="text-secondary small mb-2">{{ __('app.type.'.$table->type) }}</div>
                <div>{!! $codes[$table->id] ?? '' !!}</div>
                <div class="small text-secondary mt-2">{{ setting('restaurant_name') }}</div>
            </div>
        @endforeach
    </div>
@endsection
