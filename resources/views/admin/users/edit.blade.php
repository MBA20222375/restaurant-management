@extends('layouts.app')

@section('title', __('app.users.edit'))
@section('pretitle', __('app.users.title'))

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')
                @include('admin.users._form')
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('app.actions.update') }}</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-link">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
