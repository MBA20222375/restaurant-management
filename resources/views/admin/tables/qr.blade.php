@extends('layouts.app')

@section('title', __('app.tables.qr_modal_title', ['number' => $table->table_number]))
@section('pretitle', __('app.tables.title'))

@section('content')
    <div class="row g-3">
        <div class="col-md-5">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">{!! $svg !!}</div>
                    <div class="h2">{{ $table->table_number }}</div>
                    <div class="text-secondary small">{{ __('app.type.'.$table->type) }} · {{ $table->location }}</div>
                    <div class="small-mono text-secondary mt-2 text-break">{{ $url }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.fields.qr_code') }}</h3>
                </div>
                <div class="card-body">
                    <p class="text-secondary">{{ __('app.tables.qr_hint') }}</p>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.tables.qr.png', $table) }}" class="btn btn-primary">
                            <x-icon name="download" class="me-1" />{{ __('app.actions.download') }} PNG
                        </a>
                        <a href="{{ route('admin.tables.qr.sheet') }}" class="btn btn-outline-secondary">
                            <x-icon name="print" class="me-1" />{{ __('app.actions.print_all_qr') }}
                        </a>
                        <form method="POST" action="{{ route('admin.tables.qr.regenerate', $table) }}"
                              onsubmit="return confirm('{{ __('app.tables.qr_regenerated') }}')">
                            @csrf
                            <button class="btn btn-outline-danger">
                                <x-icon name="refresh" class="me-1" />{{ __('app.actions.regenerate') }}
                            </button>
                        </form>
                    </div>

                    <div class="mt-4">
                        <div class="text-uppercase text-secondary small fw-bold mb-2">{{ __('app.public.contact') }}</div>
                        <div>{{ setting('restaurant_name') }}</div>
                        <div class="text-secondary">{{ setting('restaurant_address') }}</div>
                        <div class="text-secondary">{{ setting('restaurant_phone') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
