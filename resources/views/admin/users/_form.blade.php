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
        <label class="form-label" for="role">{{ __('app.fields.role') }}</label>
        <select id="role" name="role" class="form-select" required>
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ __('app.roles.'.$role) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="phone">{{ __('app.fields.phone') }}</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password">{{ __('app.fields.password') }}</label>
        <input type="password" id="password" name="password" class="form-control" @if ($user->exists) placeholder="{{ __('app.users.password_keep_hint') }}" @else required @endif>
        <small class="form-hint">{{ __('app.users.password_hint') }}</small>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password_confirmation">{{ __('app.fields.password_confirmation') }}</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control">
    </div>
    <div class="col-12">
        <label class="form-check">
            <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $user->is_active ?? true))>
            <span class="form-check-label">{{ __('app.fields.active_account') }}</span>
        </label>
    </div>
</div>
