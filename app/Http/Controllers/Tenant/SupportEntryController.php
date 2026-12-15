<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

final class SupportEntryController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(string $token): RedirectResponse
    {
        $payload = Cache::store('file')->pull('support-entry:'.$token);

        abort_unless(
            is_array($payload) && (string) ($payload['tenant'] ?? '') === (string) tenant('id'),
            403,
            'El acceso de soporte venció. Genérelo de nuevo desde la plataforma.'
        );

        $user = User::query()->whereKey($payload['user'])->where('is_support', true)->where('is_active', true)->firstOrFail();
        Auth::login($user);
        request()->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $this->audit->record('support.entered', $user, 'Ingreso de soporte a la armería', [], $user);

        return redirect()->route('dashboard');
    }
}
