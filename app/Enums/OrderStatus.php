<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pendiente = 'pendiente';
    case EnProceso = 'en_proceso';
    case Entregado = 'entregado';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProceso => 'En proceso',
            self::Entregado => 'Entregado',
            self::Anulado => 'Anulado',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pendiente => 'danger',
            self::EnProceso => 'warn',
            self::Entregado => 'ok',
            self::Anulado => 'mute',
        };
    }

    public function rowClass(): string
    {
        return 'order-row order-row--'.$this->value;
    }

    /**
     * @return list<self>
     */
    public static function operational(): array
    {
        return [self::Pendiente, self::EnProceso, self::Entregado];
    }
}
