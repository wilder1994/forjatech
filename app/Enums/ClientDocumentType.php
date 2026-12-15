<?php

declare(strict_types=1);

namespace App\Enums;

enum ClientDocumentType: string
{
    case Cc = 'cc';
    case Nit = 'nit';
    case Ce = 'ce';
    case Pasaporte = 'pasaporte';

    public function label(): string
    {
        return match ($this) {
            self::Cc => 'Cédula',
            self::Nit => 'NIT',
            self::Ce => 'Cédula de extranjería',
            self::Pasaporte => 'Pasaporte',
        };
    }
}
