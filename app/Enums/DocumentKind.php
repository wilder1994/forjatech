<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentKind: string
{
    case Orden = 'orden';
    case Salvoconducto = 'salvoconducto';

    public function label(): string
    {
        return match ($this) {
            self::Orden => 'Orden de trabajo',
            self::Salvoconducto => 'Salvoconducto',
        };
    }
}
