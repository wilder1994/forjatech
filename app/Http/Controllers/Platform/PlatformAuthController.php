<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class PlatformAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('platform')->check()) {
            return redirect('/licencias');
        }

        return view('central.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('platform')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Credenciales de plataforma incorrectas.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        $intended = (string) $request->session()->pull('url.intended', '/licencias');
        $host = parse_url($intended, PHP_URL_HOST);
        if (is_string($host) && $host !== '' && strcasecmp($host, $request->getHost()) !== 0) {
            $intended = '/licencias';
        }

        return redirect()->to($intended !== '' ? $intended : '/licencias');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
