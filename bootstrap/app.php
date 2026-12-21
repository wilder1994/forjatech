<?php

use App\Http\Middleware\EnsureLicenseActive;
use App\Http\Middleware\EnsureModuleAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(function (Request $request) {
            $central = in_array($request->getHost(), config('tenancy.central_domains'), true);

            return $central ? '/' : '/ingresar';
        });
        $middleware->redirectUsersTo(function (Request $request) {
            $central = in_array($request->getHost(), config('tenancy.central_domains'), true);

            return $central ? '/licencias' : '/';
        });
        $middleware->alias([
            'module' => EnsureModuleAccess::class,
            'license' => EnsureLicenseActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (TenantCouldNotBeIdentifiedOnDomainException $exception, Request $request) {
            return response()->view('errors.unknown-host', ['host' => $request->getHost()], 404);
        });
    })->create();
