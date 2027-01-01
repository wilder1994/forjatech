<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Order;
use App\Support\Orders\OrderSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<Order>
 */
final class OrderBoardExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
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
        return OrderSheet::HEADERS;
    }

    /**
     * @param  Order  $row
     * @return list<string|int|float>
     */
    public function map($row): array
    {
        $payments = $row->payments
            ->map(fn ($payment) => mb_strtoupper($payment->method->label()))
            ->unique()
            ->implode(',');

        return [
            $row->ordered_at?->format('d/m/Y'),
            mb_strtolower((string) $row->ordered_at?->locale('es')->monthName),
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
            $row->delivered_at?->format('d/m/Y'),
            $payments,
            mb_strtoupper($row->status->label()),
        ];
    }
}
