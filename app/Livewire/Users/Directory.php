<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\User;
use App\Services\UserService;
use App\Support\Access\ModuleAccess;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Directory extends Component
{
    use AuthorizesModules;

    public bool $formOpen = false;

    public ?int $editing = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'colaborador';

    public bool $is_active = true;

    /** @var array<string, string> */
    public array $levels = [];

    public function mount(): void
    {
        $this->authorizeView('users');
        $this->levels = ModuleAccess::defaultsForRole(UserRole::Colaborador->value);
    }

    public function updatedRole(string $role): void
    {
        if ($this->editing === null) {
            $this->levels = ModuleAccess::defaultsForRole($role);
        }
    }

    public function create(): void
    {
        $this->authorizeManage('users');
        $this->reset(['editing', 'name', 'email', 'password']);
        $this->role = UserRole::Colaborador->value;
        $this->is_active = true;
        $this->levels = ModuleAccess::defaultsForRole($this->role);
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage('users');
        $user = User::query()->directoryVisible()->with('moduleGrants')->findOrFail($id);
        $this->editing = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->role = $user->role->value;
        $this->is_active = $user->is_active;
        $this->levels = $user->moduleLevels();
        $this->formOpen = true;
    }

    public function save(UserService $users): void
    {
        $this->authorizeManage('users');
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'password' => [$this->editing ? 'nullable' : 'required', 'string', 'min:8'],
        ]);

        $users->save([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'role' => $this->role,
            'is_active' => $this->is_active,
        ], $this->editing ? User::query()->findOrFail($this->editing) : null, $this->levels);

        $this->formOpen = false;
        session()->flash('ok', 'Usuario guardado.');
    }

    public function render()
    {
        return view('livewire.users.directory', [
            'users' => User::query()->directoryVisible()->orderBy('name')->get(),
            'roles' => UserRole::cases(),
            'modules' => ModuleAccess::modules(),
            'levelLabels' => ModuleAccess::levelLabels(),
            'canManage' => auth()->user()->canManageModule('users'),
        ]);
    }
}
