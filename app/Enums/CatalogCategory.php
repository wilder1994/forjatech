<?php

declare(strict_types=1);

namespace App\Enums;

enum CatalogCategory: string
{
    case Personalizacion = 'personalizacion';
    case Mantenimiento = 'mantenimiento';
    case Reparacion = 'reparacion';

    public function label(): string
    {
        return match ($this) {
            self::Personalizacion => 'Personalización',
            self::Mantenimiento => 'Mantenimiento',
            self::Reparacion => 'Reparación',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Personalizacion => 'Acabados Cerakote y recubrimientos.',
            self::Mantenimiento => 'Servicios preventivos, generales y correctivos.',
            self::Reparacion => 'Arreglo de piezas y sistemas del arma.',
        };
    }
}
