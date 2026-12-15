<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Access\ModuleAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UserService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>|null  $levels
     */
    public function save(array $data, ?User $user = null, ?array $levels = null): User
    {
        return DB::transaction(function () use ($data, $user, $levels): User {
            $user ??= new User();

            if ($user->exists && $user->isSupport()) {
                throw ValidationException::withMessages([
                    'email' => 'La cuenta de soporte no se administra desde Usuarios.',
                ]);
            }

            $role = UserRole::from((string) $data['role']);

            if ($user->exists && $user->isAdmin() && $role !== UserRole::Admin) {
                $this->guardLastAdmin($user);
            }

            if ($user->exists && $user->is_active && empty($data['is_active']) && $user->isAdmin()) {
                $this->guardLastAdmin($user);
            }

            $user->fill([
                'name' => trim((string) $data['name']),
                'email' => mb_strtolower(trim((string) $data['email'])),
                'role' => $role,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_support' => false,
            ]);

            if (! empty($data['password'])) {
                $user->password = (string) $data['password'];
            } elseif (! $user->exists) {
                throw ValidationException::withMessages(['password' => 'La contraseña es obligatoria.']);
            }

            $user->save();

            if ($role === UserRole::Colaborador) {
                $user->syncModuleLevels($levels ?? ModuleAccess::defaultsForRole($role->value));
            } else {
                $user->moduleGrants()->delete();
            }

            $this->audit->record($user->wasRecentlyCreated ? 'user.created' : 'user.updated', $user, 'Usuario '.$user->email);

            return $user;
        });
    }

    public function createSupport(string $email, string $password): User
    {
        return User::query()->create([
            'name' => 'Soporte',
            'email' => mb_strtolower($email),
            'password' => $password,
            'role' => UserRole::Admin,
            'is_support' => true,
            'is_active' => true,
        ]);
    }

    private function guardLastAdmin(User $user): void
    {
        $others = User::query()
            ->directoryVisible()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([
                'role' => 'Debe quedar al menos un administrador activo.',
            ]);
        }
    }
}
