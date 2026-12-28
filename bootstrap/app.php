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
        $middleware->web(append: [
            \App\Http\Middleware\RedirectExpiredSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (TenantCouldNotBeIdentifiedOnDomainException $exception, Request $request) {
            return response()->view('errors.unknown-host', ['host' => $request->getHost()], 404);
        });
        $redirectExpired = function (Request $request) {
            if (\App\Support\Auth\ExpiredSession::wantsJson($request)) {
                return response()->json(['message' => 'La sesión expiró. Inicia sesión nuevamente.'], 419);
            }

            \App\Support\Auth\ExpiredSession::rememberIntended($request);

            return redirect()
                ->guest(\App\Support\Auth\ExpiredSession::loginUrl($request))
                ->with('status', 'La sesión expiró. Inicia sesión nuevamente.');
        };
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) use ($redirectExpired) {
            return $redirectExpired($request);
        });
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) use ($redirectExpired) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            return $redirectExpired($request);
        });
    })->create();
