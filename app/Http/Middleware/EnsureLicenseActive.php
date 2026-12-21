<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureLicenseActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();
        $user = $request->user();

        if ($tenant instanceof Tenant && ! $tenant->licenseIsOpen() && ! $user?->isSupport()) {
            return response()->view('license.locked', ['tenant' => $tenant], 403);
        }

        return $next($request);
    }
}
