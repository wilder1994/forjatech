<?php

declare(strict_types=1);

use App\Http\Controllers\Platform\LicenseController;
use App\Http\Controllers\Platform\PlatformAuthController;
use Illuminate\Support\Facades\Route;

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function (): void {
        Route::middleware('guest:platform')->group(function (): void {
            Route::get('/', [PlatformAuthController::class, 'create'])->name('platform.login');
            Route::post('/ingresar', [PlatformAuthController::class, 'store'])->name('platform.login.store');
        });

        Route::post('/salir', [PlatformAuthController::class, 'destroy'])
            ->middleware('auth:platform')
            ->name('platform.logout');

        Route::middleware('auth:platform')->group(function (): void {
            Route::get('/licencias', [LicenseController::class, 'index'])->name('platform.licenses');
            Route::get('/licencias/nueva', [LicenseController::class, 'create'])->name('platform.licenses.create');
            Route::post('/licencias', [LicenseController::class, 'store'])->name('platform.licenses.store');
            Route::put('/licencias/{tenant}', [LicenseController::class, 'update'])->name('platform.licenses.update');
            Route::post('/licencias/{tenant}/soporte', [LicenseController::class, 'enter'])->name('platform.licenses.enter');
        });
    });
}
