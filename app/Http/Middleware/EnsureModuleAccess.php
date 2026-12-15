<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Access\ModuleAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module, string $level = 'view'): Response
    {
        $user = $request->user();
        $allowed = $user && (
            $user->hasFullAccess()
            || ($level === 'manage'
                ? $user->moduleLevel($module) === ModuleAccess::MANAGE
                : $user->canViewModule($module))
        );

        abort_unless($allowed, 403, 'No tiene acceso a este módulo.');

        return $next($request);
    }
}
