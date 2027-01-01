<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CatalogCategory;
use App\Enums\ClientDocumentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponClass;
use App\Support\Orders\OrderSheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

final class OrderImportService
{
    public function __construct(
        private readonly ClientService $clients,
        private readonly WeaponService $weapons,
        private readonly AuditLogger $audit,
        private readonly AlertService $alerts,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function previewFile(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getSheetByName('Control_Ordenes') ?? $spreadsheet->getSheet(0);
        $rows = $sheet->toArray(null, true, true, false);

        return $this->previewTable($rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function previewPaste(string $text): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($text)) ?: [];
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = str_contains($line, "\t") ? explode("\t", $line) : str_getcsv($line, ';');
        }

        return $this->previewTable($rows);
    }

    /**
     * @param  list<array<string, mixed>>  $preview
     * @return array{created: int, updated: int, unchanged: int, skipped: int}
     */
    public function apply(array $preview, User $actor): array
    {
        $created = 0;
        $updated = 0;
        $unchanged = 0;
        $skipped = 0;

        DB::transaction(function () use ($preview, $actor, &$created, &$updated, &$unchanged, &$skipped): void {
            foreach ($preview as $row) {
                $kind = (string) ($row['kind'] ?? '');
                if ($kind === 'igual') {
                    $unchanged++;
                    continue;
                }
                if ($kind !== 'crear' && $kind !== 'actualizar') {
                    $skipped++;
                    continue;
                }

                $order = $this->persist($row['payload'], $actor, $kind === 'crear');
                $this->alerts->refreshOrder($order);
                if ($kind === 'crear') {
                    $created++;
                } else {
                    $updated++;
                }
            }
        });

        return compact('created', 'updated', 'unchanged', 'skipped');
    }

    /**
     * @param  list<array<int, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function previewTable(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $header = array_map(fn ($value) => OrderSheet::normalize((string) $value), $rows[0]);
        $map = $this->headerMap($header);
        $body = $map === [] ? $rows : array_slice($rows, 1);
        if ($map === []) {
            $map = array_combine(OrderSheet::KEYS, range(0, 14)) ?: [];
        }

        $preview = [];
        foreach ($body as $index => $row) {
            if ($this->emptyRow($row)) {
                continue;
            }
            $preview[] = $this->previewRow($row, $map, $index + 2);
        }

        return $preview;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     * @return array<string, mixed>
     */
    private function previewRow(array $row, array $map, int $line): array
    {
        $payload = $this->payload($row, $map);
        $cells = $this->cells($payload);
        $errors = $this->errors($payload);

        if ($errors !== []) {
            return [
                'kind' => 'error',
                'cells' => $cells,
                'changed' => [],
                'observation' => 'No se carga. '.implode(' ', $errors),
                'payload' => $payload,
                'line' => $line,
            ];
        }

        $order = Order::query()
            ->with(['client', 'weapon.weaponClass', 'weapon.brand', 'weapon.caliber', 'payments'])
            ->where('year', $payload['year'])
            ->where('number', $payload['number'])
            ->first();

        if (! $order) {
            return [
                'kind' => 'crear',
                'cells' => $cells,
                'changed' => [],
                'observation' => 'Se creará. Alta de cliente, arma y orden',
                'payload' => $payload,
                'line' => $line,
            ];
        }

        $current = $this->snapshot($order);
        $changed = [];
        foreach (OrderSheet::KEYS as $index => $key) {
            if ($key === 'mes') {
                continue;
            }
            if ($this->canon($current[$key] ?? '') !== $this->canon($cells[$index] ?? '')) {
                $changed[] = $index;
            }
        }

        if ($changed === []) {
            return [
                'kind' => 'igual',
                'cells' => $cells,
                'changed' => [],
                'observation' => 'Sin cambios. Coincide con el sistema',
                'payload' => $payload,
                'line' => $line,
            ];
        }

        $labels = array_map(fn (int $index) => OrderSheet::HEADERS[$index], $changed);

        return [
            'kind' => 'actualizar',
            'cells' => $cells,
            'changed' => $changed,
            'observation' => 'Se actualizará. Cambian '.implode(', ', $labels),
            'payload' => $payload + ['order_id' => $order->id, 'changed_labels' => $labels],
            'line' => $line,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function persist(array $payload, User $actor, bool $creating): Order
    {
        $client = Client::query()->where('document_number', $payload['document'])->first();
        if (! $client) {
            $client = $this->clients->save([
                'document_type' => $payload['document_type'],
                'document_number' => $payload['document'],
                'name' => $payload['name'],
                'phone' => null,
                'email' => null,
                'address' => null,
                'city' => null,
                'notes' => null,
                'is_active' => true,
            ]);
        } elseif (mb_strtoupper($client->name) !== $payload['name']) {
            $client = $this->clients->save([
                'document_type' => $client->document_type->value,
                'document_number' => $client->document_number,
                'name' => $payload['name'],
                'phone' => $client->phone,
                'email' => $client->email,
                'address' => $client->address,
                'city' => $client->city,
                'notes' => $client->notes,
                'is_active' => $client->is_active,
            ], $client);
        }

        $weapon = Weapon::query()->where('serial_number', $payload['serial'])->first();
        $weaponData = [
            'client_id' => $client->id,
            'weapon_class_id' => $this->catalog(WeaponClass::class, $payload['class']),
            'brand_id' => $this->catalog(Brand::class, $payload['brand']),
            'caliber_id' => $this->catalog(Caliber::class, $payload['caliber']),
            'permit_number' => $payload['permit'] ?: null,
            'serial_number' => $payload['serial'],
            'notes' => $weapon?->notes,
            'is_active' => true,
        ];
        $weapon = $this->weapons->save($weaponData, $weapon);

        $order = $creating
            ? new Order()
            : Order::query()->findOrFail((int) $payload['order_id']);

        $order->fill([
            'number' => $payload['number'],
            'year' => $payload['year'],
            'client_id' => $client->id,
            'weapon_id' => $weapon->id,
            'ordered_at' => $payload['ordered_at'],
            'delivered_at' => $payload['delivered_at'],
            'status' => $payload['status'],
            'procedures_label' => $payload['procedure'],
            'subtotal' => $payload['value'],
            'created_by' => $creating ? $actor->id : $order->created_by,
        ]);
        $order->save();

        $order->items()->delete();
        $order->items()->create([
            'category' => CatalogCategory::Mantenimiento,
            'name' => $payload['procedure'],
            'procedure_name' => $payload['procedure'],
            'quantity' => 1,
            'unit_price' => $payload['value'],
            'line_total' => $payload['value'],
        ]);

        $order->payments()->delete();
        foreach ($payload['payments'] as $payment) {
            $order->payments()->create($payment);
        }

        $summary = $creating
            ? 'Orden '.$order->code().' · '.$order->status->label().' · importación'
            : 'Orden '.$order->code().' · importación · '.implode(', ', $payload['changed_labels'] ?? []);

        $this->audit->record(
            $creating ? 'order.created' : 'order.updated',
            $order,
            $summary,
            ['import' => true],
            $actor,
        );

        return $order->load(['client', 'weapon', 'items', 'payments']);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     * @return array<string, mixed>
     */
    private function payload(array $row, array $map): array
    {
        $orderedAt = $this->date($this->value($row, $map, 'fecha'));
        $deliveredAt = $this->date($this->value($row, $map, 'entrega'));
        $document = preg_replace('/\s+/', '', (string) $this->value($row, $map, 'documento')) ?? '';
        $class = $this->clean($this->value($row, $map, 'clase'));
        $status = $this->status($this->value($row, $map, 'estado'), $class);
        $value = $this->money($this->value($row, $map, 'valor'));
        $payText = $this->clean($this->value($row, $map, 'pago'));

        return [
            'ordered_at' => $orderedAt?->toDateString(),
            'year' => $orderedAt ? (int) $orderedAt->year : 0,
            'month' => $orderedAt ? mb_strtolower($orderedAt->locale('es')->monthName) : $this->clean($this->value($row, $map, 'mes')),
            'number' => (int) preg_replace('/\D+/', '', (string) $this->value($row, $map, 'orden')),
            'document' => $document,
            'document_type' => strlen($document) === 9 ? ClientDocumentType::Nit->value : ClientDocumentType::Cc->value,
            'name' => mb_strtoupper($this->clean($this->value($row, $map, 'nombre'))),
            'class' => $class === 'ANULADO' ? '' : mb_strtoupper($class),
            'brand' => mb_strtoupper($this->clean($this->value($row, $map, 'marca'))),
            'caliber' => mb_strtoupper($this->clean($this->value($row, $map, 'calibre'))),
            'permit' => mb_strtoupper($this->clean($this->value($row, $map, 'permiso'))),
            'serial' => mb_strtoupper($this->clean($this->value($row, $map, 'serie'))),
            'procedure' => mb_strtoupper($this->clean($this->value($row, $map, 'procedimiento'))),
            'value' => $value,
            'delivered_at' => $deliveredAt?->toDateString() ?? ($status === OrderStatus::Entregado ? $orderedAt?->toDateString() : null),
            'pay_text' => $payText,
            'payments' => $this->payments($payText, $value, $deliveredAt ?? $orderedAt),
            'status' => $status,
            'status_raw' => mb_strtoupper($this->clean($this->value($row, $map, 'estado'))),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    private function cells(array $payload): array
    {
        return [
            $payload['ordered_at'] ? Carbon::parse($payload['ordered_at'])->format('d/m/Y') : '',
            (string) $payload['month'],
            $payload['number'] > 0 ? (string) $payload['number'] : '',
            (string) $payload['document'],
            (string) $payload['name'],
            (string) $payload['class'],
            (string) $payload['brand'],
            (string) $payload['caliber'],
            (string) $payload['permit'],
            (string) $payload['serial'],
            (string) $payload['procedure'],
            $this->formatMoney((float) $payload['value']),
            $payload['delivered_at'] ? Carbon::parse($payload['delivered_at'])->format('d/m/Y') : '',
            (string) $payload['pay_text'],
            $payload['status'] instanceof OrderStatus ? mb_strtoupper($payload['status']->label()) : (string) $payload['status_raw'],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    private function errors(array $payload): array
    {
        $errors = [];
        if (! $payload['ordered_at']) {
            $errors[] = 'Falta la fecha.';
        } elseif ($payload['year'] < 2020 || $payload['year'] > ((int) now()->year + 1)) {
            $errors[] = 'La fecha está fuera de rango.';
        }
        if ($payload['number'] < 1) {
            $errors[] = 'Falta el número de orden.';
        }
        if ($payload['document'] === '') {
            $errors[] = 'Falta el documento.';
        }
        if ($payload['name'] === '') {
            $errors[] = 'Falta el nombre.';
        }
        if ($payload['class'] === '') {
            $errors[] = 'Falta la clase de arma.';
        }
        if ($payload['brand'] === '') {
            $errors[] = 'Falta la marca.';
        }
        if ($payload['caliber'] === '') {
            $errors[] = 'Falta el calibre.';
        }
        if ($payload['serial'] === '') {
            $errors[] = 'Falta la serie.';
        }
        if ($payload['procedure'] === '') {
            $errors[] = 'Falta el procedimiento.';
        }
        if (! $payload['status'] instanceof OrderStatus) {
            $errors[] = 'Falta el estado.';
        }

        $weapon = $payload['serial'] !== ''
            ? Weapon::query()->where('serial_number', $payload['serial'])->first()
            : null;
        $client = $payload['document'] !== ''
            ? Client::query()->where('document_number', $payload['document'])->first()
            : null;
        if ($weapon && $client && (int) $weapon->client_id !== (int) $client->id) {
            $errors[] = 'La serie pertenece a otro cliente.';
        }
        if ($weapon && ! $client) {
            $errors[] = 'La serie ya está registrada.';
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private function snapshot(Order $order): array
    {
        $payments = $order->payments
            ->map(fn ($payment) => mb_strtoupper($payment->method->label()))
            ->unique()
            ->implode(',');

        return [
            'fecha' => $order->ordered_at?->format('d/m/Y') ?? '',
            'mes' => mb_strtolower((string) $order->ordered_at?->locale('es')->monthName),
            'orden' => $order->code(),
            'documento' => (string) $order->client?->document_number,
            'nombre' => (string) $order->client?->name,
            'clase' => (string) $order->weapon?->weaponClass?->name,
            'marca' => (string) $order->weapon?->brand?->name,
            'calibre' => (string) $order->weapon?->caliber?->name,
            'permiso' => (string) $order->weapon?->permit_number,
            'serie' => (string) $order->weapon?->serial_number,
            'procedimiento' => (string) $order->procedures_label,
            'valor' => $this->formatMoney((float) $order->subtotal),
            'entrega' => $order->delivered_at?->format('d/m/Y') ?? '',
            'pago' => $payments,
            'estado' => mb_strtoupper($order->status->label()),
        ];
    }

    /**
     * @param  list<string>  $header
     * @return array<string, int>
     */
    private function headerMap(array $header): array
    {
        $aliases = OrderSheet::aliases();
        $map = [];
        foreach ($header as $index => $label) {
            $key = $aliases[$label] ?? null;
            if ($key) {
                $map[$key] = $index;
            }
        }

        return isset($map['orden'], $map['documento']) ? $map : [];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function emptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function value(array $row, array $map, string $key): mixed
    {
        $index = $map[$key] ?? null;

        return $index === null ? null : ($row[$index] ?? null);
    }

    private function clean(mixed $value): string
    {
        return trim((string) $value);
    }

    private function date(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->startOfDay();
        }

        $text = trim((string) $value);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'm/d/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $text);
                if ($date !== false) {
                    return $date->startOfDay();
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($text)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function money(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $text = trim((string) $value);
        if ($text === '') {
            return 0.0;
        }
        if (preg_match('/^\d+(\.\d{1,2})?$/', $text) === 1) {
            return round((float) $text, 2);
        }

        $text = str_replace(['$', ' '], '', $text);
        if (str_contains($text, ',') && str_contains($text, '.')) {
            $text = str_replace('.', '', $text);
            $text = str_replace(',', '.', $text);
        } else {
            $text = str_replace([',', '.'], '', $text);
        }

        return round((float) $text, 2);
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    private function status(mixed $value, string $className): ?OrderStatus
    {
        $text = mb_strtoupper($this->clean($value));
        if ($text === '' && mb_strtoupper($className) === 'ANULADO') {
            return OrderStatus::Anulado;
        }

        return match (true) {
            str_contains($text, 'PROCESO') => OrderStatus::EnProceso,
            str_contains($text, 'PEND') => OrderStatus::Pendiente,
            str_contains($text, 'ANUL') => OrderStatus::Anulado,
            str_contains($text, 'ENTREG') => OrderStatus::Entregado,
            default => null,
        };
    }

    /**
     * @return list<array{method: string, amount: float, paid_at: string, notes: string|null}>
     */
    private function payments(string $raw, float $value, ?Carbon $paidAt): array
    {
        $text = mb_strtoupper(trim($raw));
        if ($text === '' || $text === '0' || str_contains($text, 'PENDIENTE') || ! $paidAt) {
            return [];
        }

        $amount = $value;
        if (preg_match('/ABONO\s*([\d\.\,]+)/', $text, $match) === 1) {
            $amount = $this->money($match[1]);
        }
        if ($amount <= 0) {
            return [];
        }

        $methods = [];
        if (str_contains($text, 'GARANT')) {
            $methods[] = PaymentMethod::Garantia;
        }
        if (str_contains($text, 'EFECT')) {
            $methods[] = PaymentMethod::Efectivo;
        }
        if (str_contains($text, 'TRANSF')) {
            $methods[] = PaymentMethod::Transferencia;
        }
        if ($methods === []) {
            $methods[] = PaymentMethod::Otro;
        }

        $share = round($amount / count($methods), 2);

        return array_map(fn (PaymentMethod $method) => [
            'method' => $method->value,
            'amount' => $share,
            'paid_at' => $paidAt->toDateString(),
            'notes' => $raw !== '' ? $raw : null,
        ], $methods);
    }

    /**
     * @param  class-string<WeaponClass|Brand|Caliber>  $class
     */
    private function catalog(string $class, string $name): int
    {
        return (int) $class::query()->firstOrCreate(
            ['name' => $name],
            ['is_active' => true, 'sort' => 0],
        )->id;
    }

    private function canon(string $value): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $value) ?? $value));
    }
}
