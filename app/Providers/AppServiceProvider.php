<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\CatalogItemRepository;
use App\Contracts\Repositories\ClientRepository;
use App\Contracts\Repositories\OrderRepository;
use App\Models\Alert;
use App\Models\ShopSetting;
use App\Repositories\EloquentCatalogItemRepository;
use App\Repositories\EloquentClientRepository;
use App\Repositories\EloquentOrderRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Stancl\Tenancy\Events\TenancyBootstrapped;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderRepository::class, EloquentOrderRepository::class);
        $this->app->bind(ClientRepository::class, EloquentClientRepository::class);
        $this->app->bind(CatalogItemRepository::class, EloquentCatalogItemRepository::class);
    }

    public function boot(): void
    {
        \Illuminate\Support\Carbon::setLocale(config('app.locale'));

        config([
            'livewire.temporary_file_upload.disk' => 'livewire',
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:20480'],
        ]);

        Livewire::setUpdateRoute(function ($handle, $path) {
            return Route::post($path, $handle)->middleware([
                'web',
                InitializeTenancyByDomain::class,
            ]);
        });

        $this->app->booted(function (): void {
            foreach (['livewire.upload-file', 'livewire.preview-file'] as $name) {
                $route = Route::getRoutes()->getByName($name);
                if ($route) {
                    $route->middleware(['web', InitializeTenancyByDomain::class]);
                }
            }
        });

        Event::listen(TenancyBootstrapped::class, function (): void {
            $path = storage_path('app/tenants/'.tenant('id'));
            if (! is_dir($path)) {
                mkdir($path, 0775, true);
            }

            config(['filesystems.disks.local.root' => $path]);
            Storage::forgetDisk('local');
            if (app()->runningInConsole() && ! Schema::hasTable('shop_settings')) {
                return;
            }
            View::share('shop', ShopSetting::query()->first());
        });

        View::composer('layouts.app', function ($view): void {
            if (! tenant()) {
                return;
            }

            $view->with('shop', ShopSetting::current());
            $view->with('unreadAlerts', Alert::query()->whereNull('read_at')->count());
        });

        View::composer('layouts.guest', function ($view): void {
            if (tenant()) {
                $view->with('shop', ShopSetting::query()->first());
            }
        });
    }
}
