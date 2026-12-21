<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LicenseService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function provision(array $data): Tenant
    {
        $slug = Str::lower((string) $data['slug']);
        $reserved = ['www', 'app', 'admin', 'plataforma', 'soporte', 'localhost', 'forjatech'];

        if (! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,18}[a-z0-9])?$/', $slug) || in_array($slug, $reserved, true)) {
            throw ValidationException::withMessages([
                'slug' => 'El subdominio solo admite letras, números y guion, y no puede ser una palabra reservada.',
            ]);
        }

        if (Tenant::query()->whereKey($slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Ese subdominio ya tiene licencia.']);
        }

        $tenant = Tenant::query()->create([
            'id' => $slug,
            'name' => trim((string) $data['name']),
            'plan' => $data['plan'] ?: 'standard',
            'status' => 'active',
            'license_starts_at' => $data['license_starts_at'],
            'license_ends_at' => $data['license_ends_at'] ?: null,
            'tagline' => $data['tagline'] ?: 'Especializados en recubrimiento cerámico Cerakote',
        ]);

        $tenant->createDomain($slug.'.'.config('workshop.host'));

        $this->createAdmin($tenant, $data);

        return $tenant->fresh('domains');
    }

    /**
     * El taller que se vende en el host del producto, sin subdominio.
     *
     * @param  array<string, mixed>  $data
     */
    public function openProduct(array $data): Tenant
    {
        $id = (string) config('workshop.product_tenant');
        $existing = Tenant::query()->find($id);
        if ($existing) {
            if ($existing->domains()->doesntExist()) {
                $existing->createDomain((string) config('workshop.host'));
            }
            $hasAdmin = $existing->run(fn (): bool => User::query()->where('email', mb_strtolower(trim((string) ($data['admin_email'] ?? ''))))->exists());
            if (! $hasAdmin && filled($data['admin_email'] ?? null)) {
                $this->createAdmin($existing, $data);
            }

            return $existing->load('domains');
        }

        $tenant = Tenant::query()->create([
            'id' => $id,
            'name' => trim((string) ($data['name'] ?? 'Forjatech')),
            'plan' => $data['plan'] ?? 'standard',
            'status' => 'active',
            'license_starts_at' => $data['license_starts_at'] ?? now()->toDateString(),
            'license_ends_at' => $data['license_ends_at'] ?? null,
            'tagline' => $data['tagline'] ?? 'Especializados en recubrimiento cerámico Cerakote',
        ]);

        $tenant->createDomain((string) config('workshop.host'));
        $this->createAdmin($tenant, $data);

        return $tenant->fresh('domains');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createAdmin(Tenant $tenant, array $data): void
    {
        $tenant->run(function () use ($data): void {
            User::query()->create([
                'name' => trim((string) $data['admin_name']),
                'email' => mb_strtolower(trim((string) $data['admin_email'])),
                'password' => (string) $data['admin_password'],
                'role' => UserRole::Admin,
                'is_support' => false,
                'is_active' => true,
            ]);
        });
    }
}
