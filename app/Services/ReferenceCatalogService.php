<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Brand;
use App\Models\Caliber;
use App\Models\CatalogItem;
use App\Models\NamedCatalog;
use App\Models\Procedure;
use App\Models\Weapon;
use App\Models\WeaponClass;
use Illuminate\Validation\ValidationException;

final class ReferenceCatalogService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name: string, is_active: bool, sort?: int}  $data
     */
    public function save(string $type, array $data, ?int $id = null): NamedCatalog
    {
        $class = $this->classFor($type);
        /** @var NamedCatalog $record */
        $record = $id ? $class::query()->findOrFail($id) : new $class();
        $record->fill([
            'name' => mb_strtoupper(trim($data['name'])),
            'is_active' => $data['is_active'],
            'sort' => $data['sort'] ?? 0,
        ]);
        $record->save();

        $this->audit->record('reference.saved', $record, $type.' '.$record->name);

        return $record;
    }

    public function delete(string $type, int $id): void
    {
        $class = $this->classFor($type);
        /** @var NamedCatalog $record */
        $record = $class::query()->findOrFail($id);

        $used = match ($type) {
            'clase' => Weapon::query()->where('weapon_class_id', $id)->exists(),
            'marca' => Weapon::query()->where('brand_id', $id)->exists(),
            'calibre' => Weapon::query()->where('caliber_id', $id)->exists(),
            'procedimiento' => CatalogItem::query()->where('procedure_id', $id)->exists(),
            default => false,
        };

        if ($used) {
            throw ValidationException::withMessages([
                'name' => 'Está en uso. Desactívelo para que no aparezca en formularios nuevos.',
            ]);
        }

        $this->audit->record('reference.deleted', $record, $type.' eliminado '.$record->name);
        $record->delete();
    }

    /**
     * @return class-string<NamedCatalog>
     */
    private function classFor(string $type): string
    {
        return match ($type) {
            'clase' => WeaponClass::class,
            'marca' => Brand::class,
            'calibre' => Caliber::class,
            'procedimiento' => Procedure::class,
            default => throw ValidationException::withMessages(['type' => 'Catálogo desconocido.']),
        };
    }
}
