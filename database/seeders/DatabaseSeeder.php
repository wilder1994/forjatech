<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Services\LicenseService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PlatformUser::query()->updateOrCreate(
            ['email' => env('PLATFORM_EMAIL', 'plataforma@forjatech.test')],
            [
                'name' => 'Forjatech',
                'password' => env('PLATFORM_PASSWORD', 'Forja2026*'),
            ],
        );

        if (Tenant::query()->find('demo')) {
            return;
        }

        app(LicenseService::class)->provision([
            'slug' => 'demo',
            'name' => 'Armería Cerakote',
            'tagline' => 'Especializados en recubrimiento cerámico Cerakote',
            'plan' => 'standard',
            'license_starts_at' => now()->toDateString(),
            'license_ends_at' => now()->addYear()->toDateString(),
            'admin_name' => 'Administrador',
            'admin_email' => 'admin@armeria.test',
            'admin_password' => 'Admin2026*',
        ]);
    }
}
