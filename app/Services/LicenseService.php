<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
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

        $tenant->createDomain($slug);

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

        return $tenant->fresh('domains');
    }

    public function supportEntryUrl(Tenant $tenant, string $root): string
    {
        $userId = $tenant->run(fn () => User::query()->where('is_support', true)->value('id'));

        if (! $userId) {
            throw ValidationException::withMessages(['tenant' => 'La armería no tiene cuenta de soporte.']);
        }

        $token = Str::random(64);
        Cache::store('file')->put('support-entry:'.$token, [
            'tenant' => $tenant->getTenantKey(),
            'user' => $userId,
        ], now()->addMinutes(2));

        $parts = parse_url($root);
        $scheme = $parts['scheme'] ?? 'http';
        $host = $parts['host'] ?? 'localhost';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return $scheme.'://'.$tenant->getTenantKey().'.'.$host.$port.'/soporte/acceso/'.$token;
    }
}
