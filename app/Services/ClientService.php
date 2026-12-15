<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Client;
use Illuminate\Validation\ValidationException;

final class ClientService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?Client $client = null): Client
    {
        $client ??= new Client();
        $document = preg_replace('/\s+/', '', (string) $data['document_number']) ?? '';
        $taken = Client::query()
            ->where('document_type', $data['document_type'])
            ->where('document_number', $document)
            ->when($client->exists, fn ($query) => $query->whereKeyNot($client->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'document_number' => 'Ya existe un cliente con ese documento.',
            ]);
        }

        $client->fill([
            'document_type' => $data['document_type'],
            'document_number' => $document,
            'name' => mb_strtoupper(trim((string) $data['name'])),
            'phone' => $data['phone'] ?: null,
            'email' => $data['email'] ?: null,
            'address' => $data['address'] ?: null,
            'city' => $data['city'] ?: null,
            'notes' => $data['notes'] ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
        $client->save();

        $this->audit->record($client->wasRecentlyCreated ? 'client.created' : 'client.updated', $client, 'Cliente '.$client->name);

        return $client;
    }

    public function delete(Client $client): void
    {
        if ($client->orders()->exists()) {
            throw ValidationException::withMessages([
                'client' => 'El cliente tiene órdenes. Desactívelo en lugar de eliminarlo.',
            ]);
        }

        $this->audit->record('client.deleted', $client, 'Cliente eliminado '.$client->name);
        $client->weapons()->delete();
        $client->delete();
    }
}
