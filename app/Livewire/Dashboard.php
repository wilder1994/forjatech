<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesModules;
use App\Services\AlertService;
use App\Services\DashboardService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Dashboard extends Component
{
    use AuthorizesModules;

    public int $year;

    public function mount(AlertService $alerts): void
    {
        $this->authorizeView('dashboard');
        $this->year = (int) now()->year;
        $alerts->refreshAll();
    }

    public function render(DashboardService $dashboard)
    {
        $snapshot = $dashboard->snapshot($this->year);

        return view('livewire.dashboard', [
            'snapshot' => $snapshot,
            'charts' => [
                'months' => ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
                'received' => array_values($snapshot->receivedByMonth),
                'delivered' => array_values($snapshot->deliveredByMonth),
                'revenue' => array_values($snapshot->revenueByMonth),
                'procedures' => $snapshot->procedures,
            ],
            'canOrders' => auth()->user()->canViewModule('orders'),
            'canClients' => auth()->user()->canViewModule('clients'),
        ]);
    }
}
