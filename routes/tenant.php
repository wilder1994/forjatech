<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\ClientOrdersExportController;
use App\Http\Controllers\Tenant\DocumentController;
use App\Http\Controllers\Tenant\IndumilPdfController;
use App\Http\Controllers\Tenant\ShopLogoController;
use App\Http\Controllers\Tenant\SupportSsoController;
use App\Livewire\Alerts\Inbox;
use App\Livewire\Auth\Login;
use App\Livewire\Catalog\Board as CatalogBoard;
use App\Livewire\Clients\Directory as ClientDirectory;
use App\Livewire\Clients\Profile as ClientProfile;
use App\Livewire\Dashboard;
use App\Livewire\Indumil\Report as IndumilReport;
use App\Livewire\Orders\Board as OrderBoard;
use App\Livewire\Orders\Editor as OrderEditor;
use App\Livewire\Settings\Workshop;
use App\Livewire\Users\Directory as UserDirectory;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/ingresar', Login::class)->name('login');
    });

    Route::get('/soporte/acceso/{token}', SupportSsoController::class)
        ->where('token', '[A-Za-z0-9._\\-]+')
        ->name('support.sso');
    Route::post('/salir', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'license'])->group(function (): void {
        Route::get('/session/ping', fn () => response()->noContent())->name('session.ping');
        Route::get('/', Dashboard::class)->middleware('module:dashboard')->name('dashboard');
        Route::get('/ordenes', OrderBoard::class)->middleware('module:orders')->name('orders.index');
        Route::get('/ordenes/nueva', OrderEditor::class)->middleware('module:orders')->name('orders.create');
        Route::get('/ordenes/{order}/editar', OrderEditor::class)->middleware('module:orders')->name('orders.edit');
        Route::get('/ordenes/pdf-pendiente/{index}', [DocumentController::class, 'pending'])->whereNumber('index')->middleware('module:orders')->name('orders.document.pending');
        Route::get('/ordenes/documentos/{document}', DocumentController::class)->middleware('module:orders')->name('orders.document');
        Route::get('/indumil', IndumilReport::class)->middleware('module:indumil')->name('indumil');
        Route::get('/indumil/pdf', IndumilPdfController::class)->middleware('module:indumil')->name('indumil.pdf');
        Route::get('/clientes', ClientDirectory::class)->middleware('module:clients')->name('clients.index');
        Route::get('/clientes/{client}', ClientProfile::class)->middleware('module:clients')->name('clients.show');
        Route::get('/clientes/{client}/excel', ClientOrdersExportController::class)->middleware('module:clients')->name('clients.export');
        Route::get('/catalogo/{category}', CatalogBoard::class)
            ->whereIn('category', ['personalizacion', 'mantenimiento', 'reparacion'])
            ->name('catalog');
        Route::get('/usuarios', UserDirectory::class)->middleware('module:users')->name('users.index');
        Route::get('/configuracion', Workshop::class)->middleware('module:settings')->name('settings');
        Route::get('/notificaciones', Inbox::class)->middleware('module:alerts')->name('alerts');
        Route::get('/marca/{kind}', ShopLogoController::class)->whereIn('kind', ['logo', 'header'])->name('shop.logo');
    });
});
