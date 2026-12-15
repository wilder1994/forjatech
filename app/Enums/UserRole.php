<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Colaborador = 'colaborador';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Colaborador => 'Colaborador',
        };
    }
}
