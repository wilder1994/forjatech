<?php

declare(strict_types=1);

namespace App\Livewire\Alerts;

use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Alert;
use App\Services\AlertService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Inbox extends Component
{
    use AuthorizesModules;

    public function mount(AlertService $alerts): void
    {
        $this->authorizeView('alerts');
        $alerts->refreshAll();
    }

    public function read(int $id): void
    {
        $alert = Alert::query()->findOrFail($id);
        $alert->forceFill(['read_at' => now()])->save();
        if ($alert->href) {
            $this->redirect($alert->href, navigate: false);
        }
    }

    public function readAll(): void
    {
        Alert::query()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render()
    {
        return view('livewire.alerts.inbox', [
            'alerts' => Alert::query()->latest()->limit(80)->get(),
        ]);
    }
}
