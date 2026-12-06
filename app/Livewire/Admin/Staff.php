<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Staff')]
class Staff extends Component
{
    public string $filterRole = '';

    public string $q = '';

    public string $notice = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $formRole = 'waiter';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->formRole = User::ROLE_WAITER;
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->formRole = $user->role;
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = (bool) $user->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'formRole' => ['required', Rule::in(User::ROLES)],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        if ($this->editingId) {
            $user = User::findOrFail($this->editingId);

            if ($user->id === auth()->id() && ! $data['is_active']) {
                $this->addError('is_active', __('app.users.cannot_deactivate_self'));

                return;
            }

            if ($user->id === auth()->id() && $data['formRole'] !== User::ROLE_ADMIN) {
                $this->addError('formRole', __('app.users.cannot_deactivate_self'));

                return;
            }

            if ($user->isAdmin() && $data['formRole'] !== User::ROLE_ADMIN && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
                $this->addError('formRole', __('app.users.cannot_deactivate_self'));

                return;
            }

            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $data['formRole'],
                'is_active' => $data['is_active'],
            ];

            if (filled($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $user->fill($payload)->save();
            $this->notice = __('app.users.updated');
        } else {
            User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $data['formRole'],
                'password' => $data['password'],
                'is_active' => $data['is_active'],
                'email_verified_at' => now(),
            ]);
            $this->notice = __('app.users.created');
        }

        $this->showForm = false;
    }

    public function toggleActive(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->addError('staff', __('app.users.cannot_deactivate_self'));

            return;
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $this->notice = __('app.users.updated');
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id() || ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1)) {
            $this->addError('staff', __('app.users.cannot_delete_self'));

            return;
        }

        $user->delete();
        $this->notice = __('app.users.deleted');
    }

    public function render()
    {
        $users = User::query()
            ->when($this->filterRole !== '', fn ($q) => $q->where('role', $this->filterRole))
            ->when($this->q !== '', fn ($q) => $q->where(function ($query) {
                $term = '%'.$this->q.'%';
                $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
            }))
            ->orderBy('name')
            ->limit(100)
            ->get();

        return view('livewire.admin.staff', [
            'users' => $users,
            'roles' => User::ROLES,
        ]);
    }
}
