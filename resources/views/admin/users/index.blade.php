@extends('layouts.app')

@section('title', __('app.users.title'))
@section('pretitle', __('app.nav.administration'))

@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
        <x-icon name="plus" class="me-1" />{{ __('app.users.new') }}
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center w-100">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control w-auto" placeholder="{{ __('app.common.search_placeholder') }}">
                <select name="role" class="form-select w-auto">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(request('role') === $role)>{{ __('app.roles.'.$role) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-secondary">{{ __('app.actions.filter') }}</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.fields.name') }}</th>
                    <th>{{ __('app.fields.email') }}</th>
                    <th>{{ __('app.fields.role') }}</th>
                    <th>{{ __('app.fields.phone') }}</th>
                    <th>{{ __('app.fields.status') }}</th>
                    <th class="text-end">{{ __('app.common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm avatar-rounded" style="background-image: url('{{ $user->avatarUrl() }}')"></span>
                                {{ $user->name }}
                            </div>
                        </td>
                        <td class="small-mono">{{ $user->email }}</td>
                        <td>{{ $user->roleLabel() }}</td>
                        <td>{{ $user->phone ?? '—' }}</td>
                        <td>
                            @if ($user->is_active)
                                <span class="badge bg-green-lt text-green">{{ __('app.status.active') }}</span>
                            @else
                                <span class="badge bg-secondary-lt">{{ __('app.status.inactive') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-ghost-secondary">
                                <x-icon name="edit" size="16" />
                            </a>
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline"
                                      onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-ghost-danger"><x-icon name="trash" size="16" /></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
