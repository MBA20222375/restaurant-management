@extends('layouts.app')

@section('title', __('app.profile.title'))
@section('pretitle', __('app.nav.profile'))

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.profile.details') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name">{{ __('app.fields.name') }}</label>
                                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">{{ __('app.fields.email') }}</label>
                                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="phone">{{ __('app.fields.phone') }}</label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="avatar">{{ __('app.fields.avatar') }}</label>
                                <input type="file" id="avatar" name="avatar" accept="image/png,image/jpeg" class="form-control">
                                <small class="form-hint">{{ __('app.profile.avatar_hint') }}</small>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">{{ __('app.actions.save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body text-center">
                    <span class="avatar avatar-xl avatar-rounded mb-3" style="background-image: url('{{ $user->avatarUrl() }}')"></span>
                    <h3 class="mb-1">{{ $user->name }}</h3>
                    <div class="text-secondary">{{ $user->roleLabel() }}</div>
                    <div class="mt-2 small text-secondary">{{ $user->email }}</div>
                    @if ($user->phone)
                        <div class="small text-secondary">{{ $user->phone }}</div>
                    @endif
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.profile.change_password') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label" for="current_password">{{ __('app.fields.current_password') }}</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">{{ __('app.fields.new_password') }}</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password_confirmation">{{ __('app.fields.new_password_confirmation') }}</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary">{{ __('app.profile.change_password') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
