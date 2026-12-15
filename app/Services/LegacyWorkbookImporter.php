<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ClientDocumentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Client;
use App\Models\Order;
use App\Models\Procedure;
use App\Models\Weapon;
use App\Models\WeaponClass;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

final class LegacyWorkbookImporter
{
    /**
     * @return array{orders: int, clients: int, skipped: int}
     */
    public function import(UploadedFile $file): array
    {
        $sheet = IOFactory::load($file->getRealPath())->getSheetByName('Control_Ordenes')
            ?? IOFactory::load($file->getRealPath())->getSheet(0);

        $rows = $sheet->toArray(null, true, true, true);
        $header = array_shift($rows) ?: [];
        $map = [];
        foreach ($header as $column => $label) {
            $map[$this->normalize((string) $label)] = $column;
        }

        $createdOrders = 0;
        $createdClients = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $number = (int) $this->cell($row, $map, 'numero de orden');
            $document = preg_replace('/\s+/', '', (string) $this->cell($row, $map, 'numero de documento')) ?? '';
            $name = trim((string) $this->cell($row, $map, 'nombre / razon social'));

            if ($number === 0 || $document === '' || $name === '') {
                $skipped++;
                continue;
            }

            $orderedAt = $this->date($this->cell($row, $map, 'fecha'));
            if ($orderedAt === null) {
                $skipped++;
                continue;
            }

            $year = (int) $orderedAt->format('Y');
            if (Order::query()->where('year', $year)->where('number', $number)->exists()) {
                $skipped++;
                continue;
            }

            $clientExisted = Client::query()->where('document_number', $document)->exists();
            $client = Client::query()->firstOrCreate(
                ['document_number' => $document],
                [
                    'document_type' => strlen($document) >= 9 ? ClientDocumentType::Nit : ClientDocumentType::Cc,
                    'name' => mb_strtoupper($name),
                    'is_active' => true,
                ],
            );
            if (! $clientExisted) {
                $createdClients++;
            }

            $className = $this->clean($this->cell($row, $map, 'clase de arma'));
            $status = $this->status($this->cell($row, $map, 'estado'), $className);
            if ($className === '' || $className === 'ANULADO') {
                $className = 'PISTOLA';
            }

            $weapon = Weapon::query()->firstOrCreate(
                ['serial_number' => $this->clean($this->cell($row, $map, 'numero de serie')) ?: ('SIN-SERIE-'.$number)],
                [
                    'client_id' => $client->id,
                    'weapon_class_id' => $this->catalog(WeaponClass::class, $className),
                    'brand_id' => $this->catalog(Brand::class, $this->clean($this->cell($row, $map, 'marca')) ?: 'SIN MARCA'),
                    'caliber_id' => $this->catalog(Caliber::class, $this->clean($this->cell($row, $map, 'calibre')) ?: 'SIN CALIBRE'),
                    'permit_number' => $this->clean($this->cell($row, $map, 'numero de permiso')) ?: null,
                    'is_active' => true,
                ],
            );

            $procedure = $this->clean($this->cell($row, $map, 'procedimiento'));
            if ($procedure !== '') {
                $this->catalog(Procedure::class, $procedure);
            }

            $value = (float) str_replace([',', ' '], ['', ''], (string) $this->cell($row, $map, 'valor'));
            $order = Order::query()->create([
                'number' => $number,
                'year' => $year,
                'client_id' => $client->id,
                'weapon_id' => $weapon->id,
                'ordered_at' => $orderedAt->toDateString(),
                'delivered_at' => $this->date($this->cell($row, $map, 'fecha de entrega'))?->toDateString(),
                'status' => $status,
                'procedures_label' => $procedure,
                'subtotal' => $value,
                'legacy_order_path' => $this->clean($this->cell($row, $map, 'enlace orden')) ?: null,
                'legacy_permit_path' => $this->clean($this->cell($row, $map, 'enlace salvoconducto')) ?: null,
            ]);

            if ($procedure !== '') {
                $order->items()->create([
                    'category' => 'mantenimiento',
                    'name' => $procedure,
                    'procedure_name' => $procedure,
                    'quantity' => 1,
                    'unit_price' => $value,
                    'line_total' => $value,
                ]);
            }

            $payment = $this->payment((string) $this->cell($row, $map, 'tipo de pago'), $value);
            if ($payment !== null) {
                $order->payments()->create($payment + ['paid_at' => $orderedAt->toDateString()]);
            }

            $createdOrders++;
        }

        return ['orders' => $createdOrders, 'clients' => $createdClients, 'skipped' => $skipped];
    }

    /**
     * @param  array<string, string>  $map
     * @param  array<string, mixed>  $row
     */
    private function cell(array $row, array $map, string $key): mixed
    {
        $column = $map[$key] ?? null;

        return $column ? ($row[$column] ?? null) : null;
    }

    private function normalize(string $label): string
    {
        $label = mb_strtolower(trim($label));
        $label = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ', '°'], ['a', 'e', 'i', 'o', 'u', 'n', ''], $label);

        return preg_replace('/\s+/', ' ', $label) ?? $label;
    }

    private function clean(mixed $value): string
    {
        return trim((string) $value);
    }

    private function date(mixed $value): ?\Illuminate\Support\Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return \Illuminate\Support\Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value));
        }

        try {
            return \Illuminate\Support\Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function status(mixed $value, string $className): OrderStatus
    {
        $text = mb_strtoupper($this->clean($value));

        return match (true) {
            str_contains($text, 'PROCESO') => OrderStatus::EnProceso,
            str_contains($text, 'PEND') => OrderStatus::Pendiente,
            str_contains($text, 'ANUL') || $className === 'ANULADO' => OrderStatus::Anulado,
            str_contains($text, 'ENTREG') => OrderStatus::Entregado,
            default => OrderStatus::Pendiente,
        };
    }

    /**
     * @return array{method: PaymentMethod, amount: float, notes: string}|null
     */
    private function payment(string $raw, float $value): ?array
    {
        $text = mb_strtoupper(trim($raw));
        if ($text === '' || str_contains($text, 'PENDIENTE')) {
            return null;
        }

        $method = match (true) {
            str_contains($text, 'GARANT') => PaymentMethod::Garantia,
            str_contains($text, 'EFECT') => PaymentMethod::Efectivo,
            str_contains($text, 'TRANSF') => PaymentMethod::Transferencia,
            default => PaymentMethod::Otro,
        };

        preg_match('/(\d[\d\.]*)/', str_replace('.', '', $text), $match);
        $amount = isset($match[1]) && str_contains($text, 'ABONO') ? (float) $match[1] : $value;

        if ($amount <= 0) {
            return null;
        }

        return ['method' => $method, 'amount' => $amount, 'notes' => $raw];
    }

    /**
     * @param  class-string<\App\Models\NamedCatalog>  $class
     */
    private function catalog(string $class, string $name): int
    {
        $name = mb_strtoupper(trim($name));

        return (int) $class::query()->firstOrCreate(['name' => $name], ['is_active' => true, 'sort' => 0])->id;
    }
}
