<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
final class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function attempt(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Escriba el correo.',
            'password.required' => 'Escriba la contraseña.',
        ]);

        $ok = Auth::attempt([
            'email' => $this->email,
            'password' => $this->password,
            'is_active' => true,
        ], $this->remember);

        if (! $ok) {
            throw ValidationException::withMessages([
                'email' => 'Correo o contraseña incorrectos, o la cuenta está inactiva.',
            ]);
        }

        if (auth()->user()?->isSupport()) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Correo o contraseña incorrectos, o la cuenta está inactiva.',
            ]);
        }

        session()->regenerate();
        auth()->user()?->forceFill(['last_login_at' => now()])->save();
        $intended = (string) session()->pull('url.intended', '/');
        $host = parse_url($intended, PHP_URL_HOST);
        if (is_string($host) && $host !== '' && strcasecmp($host, request()->getHost()) !== 0) {
            $intended = '/';
        }
        $this->redirect($intended !== '' ? $intended : '/', navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
