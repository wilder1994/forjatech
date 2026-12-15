<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Weapon;
use Illuminate\Validation\ValidationException;

final class WeaponService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?Weapon $weapon = null): Weapon
    {
        $weapon ??= new Weapon();
        $serial = mb_strtoupper(trim((string) $data['serial_number']));
        $taken = Weapon::query()
            ->where('serial_number', $serial)
            ->when($weapon->exists, fn ($query) => $query->whereKeyNot($weapon->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'serial_number' => 'Esa serie ya está registrada.',
            ]);
        }

        $weapon->fill([
            'client_id' => $data['client_id'],
            'weapon_class_id' => $data['weapon_class_id'],
            'brand_id' => $data['brand_id'],
            'caliber_id' => $data['caliber_id'],
            'permit_number' => $data['permit_number'] ?: null,
            'serial_number' => $serial,
            'notes' => $data['notes'] ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
        $weapon->save();
        $weapon->load(['weaponClass', 'brand', 'caliber']);

        $this->audit->record($weapon->wasRecentlyCreated ? 'weapon.created' : 'weapon.updated', $weapon, 'Arma '.$weapon->serial_number);

        return $weapon;
    }

    public function delete(Weapon $weapon): void
    {
        if ($weapon->orders()->exists()) {
            throw ValidationException::withMessages([
                'weapon' => 'El arma tiene órdenes y no se puede eliminar.',
            ]);
        }

        $this->audit->record('weapon.deleted', $weapon, 'Arma eliminada '.$weapon->serial_number);
        $weapon->delete();
    }
}
