<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Access\ModuleAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /** @var array<string, string>|null */
    private ?array $moduleLevelsCache = null;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_support',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_support' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'role' => UserRole::class,
        ];
    }

    public function moduleGrants(): HasMany
    {
        return $this->hasMany(ModuleGrant::class);
    }

    public function scopeDirectoryVisible(Builder $query): Builder
    {
        return $query->where('is_support', false);
    }

    public function isSupport(): bool
    {
        return (bool) $this->is_support;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function hasFullAccess(): bool
    {
        return $this->isAdmin() || $this->isSupport();
    }

    public function roleLabel(): string
    {
        if ($this->isSupport()) {
            return 'Soporte';
        }

        return $this->role?->label() ?? 'Colaborador';
    }

    public function actorLabel(): string
    {
        return $this->isSupport() ? 'Sistema' : (string) $this->name;
    }

    /**
     * @return array<string, string>
     */
    public function moduleLevels(): array
    {
        if ($this->hasFullAccess()) {
            return ModuleAccess::defaultsForRole(UserRole::Admin->value);
        }

        if ($this->moduleLevelsCache !== null) {
            return $this->moduleLevelsCache;
        }

        $levels = array_fill_keys(ModuleAccess::keys(), ModuleAccess::NONE);
        $grants = $this->relationLoaded('moduleGrants') ? $this->moduleGrants : $this->moduleGrants()->get();

        foreach ($grants as $grant) {
            if (array_key_exists($grant->module, $levels) && ModuleAccess::isValidLevel($grant->level)) {
                $levels[$grant->module] = $grant->level;
            }
        }

        return $this->moduleLevelsCache = $levels;
    }

    public function moduleLevel(string $module): string
    {
        return $this->moduleLevels()[$module] ?? ModuleAccess::NONE;
    }

    public function canViewModule(string $module): bool
    {
        return $this->moduleLevel($module) !== ModuleAccess::NONE;
    }

    public function canManageModule(string $module): bool
    {
        return $this->moduleLevel($module) === ModuleAccess::MANAGE;
    }

    /**
     * @param  array<string, string>  $levels
     */
    public function syncModuleLevels(array $levels): void
    {
        $this->moduleGrants()->delete();

        foreach (ModuleAccess::keys() as $module) {
            $level = $levels[$module] ?? ModuleAccess::NONE;

            if ($level !== ModuleAccess::NONE && ModuleAccess::isValidLevel($level)) {
                $this->moduleGrants()->create([
                    'module' => $module,
                    'level' => $level,
                ]);
            }
        }

        $this->moduleLevelsCache = null;
        $this->unsetRelation('moduleGrants');
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (! $user->is_support) {
                return;
            }

            $taken = static::query()->where('is_support', true);
            if ($user->exists) {
                $taken->whereKeyNot($user->id);
            }

            if ($taken->exists()) {
                throw new \RuntimeException('Ya existe la cuenta de soporte.');
            }
        });
    }
}
