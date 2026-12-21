<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SupportSsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class SupportSsoController extends Controller
{
    public function __construct(
        private readonly SupportSsoService $sso,
        private readonly AuditLogger $audit,
    ) {}

    public function __invoke(Request $request, string $token): RedirectResponse
    {
        try {
            $claims = $this->sso->consume($token, $request->getHost());
        } catch (Throwable) {
            abort(403, 'No se pudo abrir la sesión de soporte.');
        }

        $actor = $this->sso->actor();
        Auth::login($actor, false);
        $request->session()->regenerate();
        $request->session()->put('wcodex_support', true);
        $request->session()->put('wcodex_staff_email', (string) ($claims['staff_email'] ?? ''));
        $request->session()->put(
            'wcodex_return_url',
            (string) (($claims['return_url'] ?? '') ?: config('wcodex.panel_url'))
        );
        $actor->forceFill(['last_login_at' => now()])->save();
        $this->audit->record('support.entered', $actor, 'Ingreso de soporte WCodex a la armería', [
            'staff_email' => (string) ($claims['staff_email'] ?? ''),
            'tenant' => (string) ($claims['tenant'] ?? ''),
        ], $actor);

        return redirect()->route('dashboard');
    }
}
