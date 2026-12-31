<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\OrderRepository;
use App\Enums\DocumentKind;
use App\Enums\OrderStatus;
use App\Models\CatalogItem;
use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\Weapon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class OrderService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly AuditLogger $audit,
        private readonly AlertService $alerts,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?Order $order, User $actor): Order
    {
        $order = DB::transaction(function () use ($data, $order, $actor): Order {
            $weapon = Weapon::query()->findOrFail((int) $data['weapon_id']);
            if ((int) $weapon->client_id !== (int) $data['client_id']) {
                throw ValidationException::withMessages([
                    'weapon_id' => 'El arma no pertenece al cliente.',
                ]);
            }

            $lines = $this->normalizeLines($data['lines'] ?? []);
            if ($lines === []) {
                throw ValidationException::withMessages([
                    'lines' => 'Agregue al menos un servicio del catálogo.',
                ]);
            }

            $creating = ! $order?->exists;
            $order ??= new Order();
            $orderedAt = \Illuminate\Support\Carbon::parse($data['ordered_at']);

            if ($creating) {
                $year = (int) $orderedAt->year;
                $requested = (int) ($data['number'] ?? 0);
                $number = $requested > 0 ? $requested : $this->orders->nextNumber($year);

                if ($number < 1) {
                    throw ValidationException::withMessages([
                        'number' => 'Indique un número de orden válido.',
                    ]);
                }

                if ($this->orders->numberTaken($year, $number)) {
                    throw ValidationException::withMessages([
                        'number' => 'Ese número de orden ya existe.',
                    ]);
                }

                $order->number = $number;
                $order->year = $year;
                $order->created_by = $actor->id;
            }

            $status = OrderStatus::from((string) $data['status']);
            $subtotal = array_sum(array_column($lines, 'line_total'));
            $labels = array_values(array_unique(array_filter(array_column($lines, 'procedure_name'))));

            $order->fill([
                'client_id' => $data['client_id'],
                'weapon_id' => $weapon->id,
                'ordered_at' => $orderedAt->toDateString(),
                'promised_at' => $data['promised_at'] ?: null,
                'delivered_at' => $status === OrderStatus::Entregado ? ($data['delivered_at'] ?: now()->toDateString()) : ($data['delivered_at'] ?: null),
                'status' => $status,
                'notes' => $data['notes'] ?: null,
                'procedures_label' => implode(', ', $labels),
                'subtotal' => $subtotal,
                'cancel_reason' => $status === OrderStatus::Anulado ? ($data['cancel_reason'] ?: null) : null,
            ]);
            $order->save();

            $order->items()->delete();
            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            $order->payments()->delete();
            foreach ($data['payments'] ?? [] as $payment) {
                $amount = (float) ($payment['amount'] ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                $order->payments()->create([
                    'method' => $payment['method'],
                    'amount' => $amount,
                    'paid_at' => $payment['paid_at'] ?: $orderedAt->toDateString(),
                    'reference' => $payment['reference'] ?: null,
                    'notes' => $payment['notes'] ?: null,
                ]);
            }

            $this->audit->record($creating ? 'order.created' : 'order.updated', $order, 'Orden '.$order->code().' · '.$status->label(), [
                'subtotal' => $subtotal,
                'status' => $status->value,
            ], $actor);

            return $order->load(['client', 'weapon', 'items', 'payments', 'documents']);
        });

        $this->alerts->refreshOrder($order);

        return $order;
    }

    public function storeDocument(Order $order, UploadedFile $file, DocumentKind $kind, string $displayName, string $observation, bool $duringProcess): OrderDocument
    {
        $path = $file->store('ordenes/'.$order->id, 'local');

        return $this->persistDocument($order, $path, $kind, $displayName, (int) ($file->getSize() ?: 0), $observation, $duringProcess);
    }

    public function storeStaged(Order $order, string $path, DocumentKind $kind, string $displayName, string $observation): OrderDocument
    {
        $size = Storage::disk('local')->exists($path) ? (int) Storage::disk('local')->size($path) : 0;
        $target = 'ordenes/'.$order->id.'/'.basename($path);
        if ($path !== $target && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->move($path, $target);
            $path = $target;
        }

        return $this->persistDocument($order, $path, $kind, $displayName, $size, $observation, false);
    }

    public function deleteDocument(Order $order, OrderDocument $document, User $actor): void
    {
        if (! $actor->canManageModule('orders')) {
            abort(403);
        }

        if ((int) $document->order_id !== (int) $order->id) {
            abort(404);
        }

        Storage::disk('local')->delete($document->path);
        $name = $document->original_name;
        $document->delete();
        $this->audit->record('order.document', $order, 'PDF eliminado · '.$name, [], $actor);
    }

    private function persistDocument(Order $order, string $path, DocumentKind $kind, string $displayName, int $size, string $observation, bool $duringProcess): OrderDocument
    {
        $name = trim($displayName) !== '' ? trim($displayName) : 'documento.pdf';
        $document = $order->documents()->create([
            'kind' => $kind,
            'path' => $path,
            'original_name' => $name,
            'size' => $size,
        ]);

        $summary = 'PDF adjunto '.($duringProcess ? 'durante el proceso' : 'en el alta').' · '.$name;
        if ($kind === DocumentKind::Salvoconducto) {
            $summary .= ' · salvoconducto';
        }
        $observation = trim($observation);
        if ($observation !== '') {
            $summary .= ' · '.$observation;
        }

        $this->audit->record('order.document', $order, $summary);

        return $document;
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            foreach ($order->documents as $document) {
                Storage::disk('local')->delete($document->path);
            }
            $this->audit->record('order.deleted', $order, 'Orden eliminada '.$order->code());
            $order->delete();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function normalizeLines(array $rows): array
    {
        $lines = [];

        foreach ($rows as $row) {
            $item = CatalogItem::query()->with('procedure')->find($row['catalog_item_id'] ?? 0);
            if (! $item) {
                continue;
            }

            $quantity = max(1, (int) ($row['quantity'] ?? 1));
            $unit = round((float) ($row['unit_price'] ?? $item->price), 2);

            $lines[] = [
                'catalog_item_id' => $item->id,
                'category' => $item->category,
                'name' => $item->name,
                'procedure_name' => $item->procedure?->name,
                'quantity' => $quantity,
                'unit_price' => $unit,
                'line_total' => round($quantity * $unit, 2),
            ];
        }

        return $lines;
    }
}
