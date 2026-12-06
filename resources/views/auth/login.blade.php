@extends('layouts.guest')

@section('title', __('app.auth.sign_in'))

@section('content')
    <div class="card card-md">
        <div class="card-body">
            <h2 class="h2 text-center mb-1">{{ __('app.auth.sign_in') }}</h2>
            <p class="text-secondary text-center mb-4">{{ __('app.auth.sign_in_title') }}</p>

            <form method="POST" action="{{ route('login') }}" autocomplete="off" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('app.auth.email') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-2">
                    <label class="form-label" for="password">{{ __('app.auth.password') }}</label>
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-check">
                        <input type="checkbox" name="remember" value="1" class="form-check-input">
                        <span class="form-check-label">{{ __('app.auth.remember') }}</span>
                    </label>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-primary w-100">{{ __('app.auth.sign_in') }}</button>
                </div>
            </form>
        </div>

        <div class="card-body border-top">
            <p class="text-secondary small mb-3">{{ __('app.auth.no_registration') }}</p>

            <div class="text-uppercase text-secondary small fw-bold mb-2">{{ __('app.auth.demo_accounts') }}</div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless mb-0">
                    <tbody>
                        @foreach ([
                            ['admin@restaurant.test', 'admin'],
                            ['waiter@restaurant.test', 'waiter'],
                            ['cashier@restaurant.test', 'cashier'],
                            ['kitchen@restaurant.test', 'kitchen_staff'],
                        ] as [$email, $role])
                            <tr>
                                <td class="text-secondary">{{ __('app.roles.'.$role) }}</td>
                                <td class="small-mono">{{ $email }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="text-secondary small mt-2">
                {{ __('app.auth.demo_hint') }}: <span class="small-mono">password</span>
            </div>
        </div>
    </div>
@endsection
