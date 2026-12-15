<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Contracts\Repositories\OrderRepository;
use App\Enums\OrderStatus;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Client;
use App\Models\Weapon;
use App\Models\WeaponClass;
use App\Services\WeaponService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Profile extends Component
{
    use AuthorizesModules;

    public Client $client;

    public string $q = '';

    public string $status = '';

    /** @var list<int> */
    public array $selected = [];

    public bool $weaponOpen = false;

    public ?int $weaponId = null;

    public ?int $weapon_class_id = null;

    public ?int $brand_id = null;

    public ?int $caliber_id = null;

    public string $permit_number = '';

    public string $serial_number = '';

    public string $weapon_notes = '';

    public bool $weapon_active = true;

    public function mount(Client $client): void
    {
        $this->authorizeView('clients');
        $this->client = $client;
    }

    public function export(): void
    {
        $params = array_filter([
            'q' => $this->q,
            'status' => $this->status,
            'ids' => $this->selected === [] ? null : implode(',', $this->selected),
        ]);

        $this->redirect(route('clients.export', ['client' => $this->client->id] + $params, false), navigate: false);
    }

    public function editWeapon(?int $id = null): void
    {
        $this->authorizeManage('clients');
        $this->weaponId = $id;
        $weapon = $id ? Weapon::query()->findOrFail($id) : null;
        $this->weapon_class_id = $weapon?->weapon_class_id;
        $this->brand_id = $weapon?->brand_id;
        $this->caliber_id = $weapon?->caliber_id;
        $this->permit_number = (string) $weapon?->permit_number;
        $this->serial_number = (string) $weapon?->serial_number;
        $this->weapon_notes = (string) $weapon?->notes;
        $this->weapon_active = $weapon?->is_active ?? true;
        $this->weaponOpen = true;
    }

    public function saveWeapon(WeaponService $weapons): void
    {
        $this->authorizeManage('clients');
        $this->validate([
            'weapon_class_id' => ['required', 'integer'],
            'brand_id' => ['required', 'integer'],
            'caliber_id' => ['required', 'integer'],
            'serial_number' => ['required', 'string', 'max:80'],
        ]);

        $weapons->save([
            'client_id' => $this->client->id,
            'weapon_class_id' => $this->weapon_class_id,
            'brand_id' => $this->brand_id,
            'caliber_id' => $this->caliber_id,
            'permit_number' => $this->permit_number,
            'serial_number' => $this->serial_number,
            'notes' => $this->weapon_notes,
            'is_active' => $this->weapon_active,
        ], $this->weaponId ? Weapon::query()->findOrFail($this->weaponId) : null);

        $this->weaponOpen = false;
        session()->flash('ok', 'Arma guardada.');
    }

    public function destroyWeapon(int $id, WeaponService $weapons): void
    {
        $this->authorizeManage('clients');
        $weapons->delete(Weapon::query()->findOrFail($id));
        session()->flash('ok', 'Arma eliminada.');
    }

    public function render(OrderRepository $orders)
    {
        $rows = $orders->forClient($this->client, ['q' => $this->q, 'status' => $this->status]);

        return view('livewire.clients.profile', [
            'orders' => $rows,
            'weapons' => $this->client->weapons()->with(['weaponClass', 'brand', 'caliber'])->orderBy('serial_number')->get(),
            'statuses' => OrderStatus::cases(),
            'classes' => WeaponClass::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'calibers' => Caliber::query()->where('is_active', true)->orderBy('name')->get(),
            'canManage' => auth()->user()->canManageModule('clients'),
            'totals' => [
                'all' => $this->client->orders()->count(),
                'pending' => $this->client->orders()->where('status', OrderStatus::Pendiente)->count(),
                'progress' => $this->client->orders()->where('status', OrderStatus::EnProceso)->count(),
                'done' => $this->client->orders()->where('status', OrderStatus::Entregado)->count(),
            ],
        ]);
    }
}
