<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Enums\UserRole;

final class ModuleAccess
{
    public const NONE = 'none';

    public const VIEW = 'view';

    public const MANAGE = 'manage';

    /**
     * @return array<string, array{label: string, group: string, hint: string}>
     */
    public static function modules(): array
    {
        return [
            'dashboard' => ['label' => 'Inicio', 'group' => 'Operación', 'hint' => 'Tablero e indicadores del año.'],
            'orders' => ['label' => 'Órdenes de servicio', 'group' => 'Operación', 'hint' => 'Crear, editar, anular y adjuntar PDF.'],
            'indumil' => ['label' => 'Reporte INDUMIL', 'group' => 'Operación', 'hint' => 'Consulta y descarga del reporte.'],
            'clients' => ['label' => 'Clientes', 'group' => 'Operación', 'hint' => 'Ficha, armas e historial exportable.'],
            'catalog_personalizacion' => ['label' => 'Catálogo · Personalización', 'group' => 'Catálogo comercial', 'hint' => 'Precios de acabados Cerakote.'],
            'catalog_mantenimiento' => ['label' => 'Catálogo · Mantenimiento', 'group' => 'Catálogo comercial', 'hint' => 'Precios de mantenimiento.'],
            'catalog_reparacion' => ['label' => 'Catálogo · Reparación', 'group' => 'Catálogo comercial', 'hint' => 'Precios de reparación.'],
            'users' => ['label' => 'Usuarios', 'group' => 'Administración', 'hint' => 'Cuentas, rol y matriz de permisos.'],
            'settings' => ['label' => 'Configuración', 'group' => 'Administración', 'hint' => 'Taller, clase, marca, calibre y procedimiento.'],
            'alerts' => ['label' => 'Notificaciones', 'group' => 'Administración', 'hint' => 'Avisos de órdenes y entregas.'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::modules());
    }

    /**
     * @return array<string, string>
     */
    public static function levelLabels(): array
    {
        return [
            self::NONE => 'Nada',
            self::VIEW => 'Ver',
            self::MANAGE => 'Gestionar',
        ];
    }

    public static function moduleForCategory(string $category): string
    {
        return 'catalog_'.$category;
    }

    /**
     * @return array<string, string>
     */
    public static function defaultsForRole(?string $role): array
    {
        $levels = array_fill_keys(self::keys(), self::NONE);

        if ($role === UserRole::Admin->value) {
            return array_fill_keys(self::keys(), self::MANAGE);
        }

        if ($role === UserRole::Colaborador->value) {
            foreach (['dashboard', 'orders', 'indumil', 'clients', 'alerts'] as $module) {
                $levels[$module] = self::VIEW;
            }
        }

        return $levels;
    }

    public static function isValidLevel(?string $level): bool
    {
        return in_array($level, [self::NONE, self::VIEW, self::MANAGE], true);
    }
}
