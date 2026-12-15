<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\LicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class LicenseController extends Controller
{
    public function __construct(private readonly LicenseService $licenses) {}

    public function index(): View
    {
        return view('central.licenses.index', [
            'tenants' => Tenant::query()->with('domains')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('central.licenses.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:20'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'plan' => ['required', 'in:standard,taller'],
            'license_starts_at' => ['required', 'date'],
            'license_ends_at' => ['nullable', 'date', 'after_or_equal:license_starts_at'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        $tenant = $this->licenses->provision($data);

        return redirect('/licencias')->with('ok', 'Licencia creada para '.$tenant->name.'.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended'],
            'license_ends_at' => ['nullable', 'date'],
        ]);

        $tenant->update($data);

        return back()->with('ok', 'Licencia de '.$tenant->name.' actualizada.');
    }

    public function enter(Request $request, Tenant $tenant): RedirectResponse
    {
        $url = $this->licenses->supportEntryUrl($tenant, $request->getSchemeAndHttpHost());

        return redirect()->away($url);
    }
}
