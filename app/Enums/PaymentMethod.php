<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';
    case Garantia = 'garantia';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
            self::Garantia => 'Garantía',
            self::Otro => 'Otro',
        };
    }
}
