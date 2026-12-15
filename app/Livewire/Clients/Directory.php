<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Contracts\Repositories\ClientRepository;
use App\Enums\ClientDocumentType;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Client;
use App\Services\ClientService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
final class Directory extends Component
{
    use AuthorizesModules;
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $active = '';

    public bool $formOpen = false;

    public ?int $editing = null;

    public string $document_type = 'cc';

    public string $document_number = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $city = '';

    public string $notes = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorizeView('clients');
    }

    public function create(): void
    {
        $this->authorizeManage('clients');
        $this->reset(['editing', 'document_number', 'name', 'phone', 'email', 'address', 'city', 'notes']);
        $this->document_type = 'cc';
        $this->is_active = true;
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage('clients');
        $client = Client::query()->findOrFail($id);
        $this->editing = $client->id;
        $this->document_type = $client->document_type->value;
        $this->document_number = $client->document_number;
        $this->name = $client->name;
        $this->phone = (string) $client->phone;
        $this->email = (string) $client->email;
        $this->address = (string) $client->address;
        $this->city = (string) $client->city;
        $this->notes = (string) $client->notes;
        $this->is_active = $client->is_active;
        $this->formOpen = true;
    }

    public function save(ClientService $clients): void
    {
        $this->authorizeManage('clients');
        $this->validate([
            'document_type' => ['required'],
            'document_number' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email'],
        ]);

        $clients->save($this->payload(), $this->editing ? Client::query()->findOrFail($this->editing) : null);
        $this->formOpen = false;
        session()->flash('ok', 'Cliente guardado.');
    }

    public function destroy(int $id, ClientService $clients): void
    {
        $this->authorizeManage('clients');
        $clients->delete(Client::query()->findOrFail($id));
        session()->flash('ok', 'Cliente eliminado.');
    }

    public function render(ClientRepository $clients)
    {
        return view('livewire.clients.directory', [
            'clients' => $clients->paginate(['q' => $this->q, 'active' => $this->active]),
            'types' => ClientDocumentType::cases(),
            'canManage' => auth()->user()->canManageModule('clients'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
        ];
    }
}
