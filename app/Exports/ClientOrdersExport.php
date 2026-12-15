<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Order;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<Order>
 */
final class ClientOrdersExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, Order>  $orders
     */
    public function __construct(private readonly Collection $orders) {}

    public function collection(): Collection
    {
        return $this->orders;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Fecha', 'Mes', 'N° orden', 'Documento', 'Cliente', 'Clase', 'Marca', 'Calibre',
            'Permiso', 'Serie', 'Procedimiento', 'Valor', 'Abonos', 'Saldo', 'Estado',
        ];
    }

    /**
     * @param  Order  $row
     * @return list<string|int|float>
     */
    public function map($row): array
    {
        $paid = $row->paidAmount();

        return [
            $row->ordered_at?->format('d/m/Y'),
            $row->ordered_at?->locale('es')->monthName,
            $row->code(),
            $row->client?->document_number,
            $row->client?->name,
            $row->weapon?->weaponClass?->name,
            $row->weapon?->brand?->name,
            $row->weapon?->caliber?->name,
            $row->weapon?->permit_number,
            $row->weapon?->serial_number,
            $row->procedures_label,
            (float) $row->subtotal,
            $paid,
            $row->balance(),
            $row->status->label(),
        ];
    }
}
