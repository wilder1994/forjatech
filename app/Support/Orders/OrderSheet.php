<?php

declare(strict_types=1);

namespace App\Support\Orders;

final class OrderSheet
{
    /** @var list<string> */
    public const HEADERS = [
        'Fecha',
        'Mes',
        'Número de Orden',
        'Número de Documento',
        'Nombre / Razón Social',
        'Clase de Arma',
        'Marca',
        'Calibre',
        'Número de Permiso',
        'Número de Serie',
        'Procedimiento',
        'Valor',
        'Fecha de Entrega',
        'Tipo de Pago',
        'ESTADO',
    ];

    /** @var list<string> */
    public const KEYS = [
        'fecha',
        'mes',
        'orden',
        'documento',
        'nombre',
        'clase',
        'marca',
        'calibre',
        'permiso',
        'serie',
        'procedimiento',
        'valor',
        'entrega',
        'pago',
        'estado',
    ];

    public static function normalize(string $label): string
    {
        $label = mb_strtolower(trim($label));
        $label = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ', '°'], ['a', 'e', 'i', 'o', 'u', 'n', ''], $label);

        return preg_replace('/\s+/', ' ', $label) ?? $label;
    }

    /**
     * @return array<string, string>
     */
    public static function aliases(): array
    {
        return [
            'fecha' => 'fecha',
            'mes' => 'mes',
            'numero de orden' => 'orden',
            'n orden' => 'orden',
            'orden' => 'orden',
            'numero de documento' => 'documento',
            'documento' => 'documento',
            'nombre / razon social' => 'nombre',
            'nombre' => 'nombre',
            'clase de arma' => 'clase',
            'clase' => 'clase',
            'marca' => 'marca',
            'calibre' => 'calibre',
            'numero de permiso' => 'permiso',
            'permiso' => 'permiso',
            'numero de serie' => 'serie',
            'serie' => 'serie',
            'procedimiento' => 'procedimiento',
            'valor' => 'valor',
            'fecha de entrega' => 'entrega',
            'tipo de pago' => 'pago',
            'estado' => 'estado',
        ];
    }
}
