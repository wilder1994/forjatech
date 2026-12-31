<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Contracts\Repositories\CatalogItemRepository;
use App\Contracts\Repositories\ClientRepository;
use App\Contracts\Repositories\OrderRepository;
use App\Enums\CatalogCategory;
use App\Enums\ClientDocumentType;
use App\Enums\DocumentKind;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\CatalogItem;
use App\Models\Client;
use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\Weapon;
use App\Models\WeaponClass;
use App\Services\ClientService;
use App\Services\OrderService;
use App\Services\WeaponService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
final class Editor extends Component
{
    use AuthorizesModules;
    use WithFileUploads;

    public ?int $orderId = null;

    public string $orderNumber = '';

    public string $suggestedOrderNumber = '';

    public bool $readonly = false;

    public string $ordered_at = '';

    public string $promised_at = '';

    public string $delivered_at = '';

    public string $status = 'pendiente';

    public string $notes = '';

    public string $cancel_reason = '';

    public ?int $client_id = null;

    public string $clientQuery = '';

    public ?int $weapon_id = null;

    public string $weaponQuery = '';

    /** @var list<array<string, mixed>> */
    public array $lines = [];

    /** @var list<array<string, mixed>> */
    public array $payments = [];

    public bool $clientOpen = false;

    public bool $clientReady = false;

    public bool $weaponOpen = false;

    public bool $weaponReady = false;

    public bool $lineOpen = false;

    public string $lineKind = 'mantenimiento';

    public ?int $lineItemId = null;

    public string $lineQty = '1';

    public string $linePrice = '';

    public bool $payOpen = false;

    public bool $payAsk = false;

    public string $payMode = 'abono';

    public string $payMethod = 'efectivo';

    public string $payAmount = '';

    public string $payDate = '';

    public string $payReference = '';

    public bool $historyOpen = false;

    public string $pdfName = '';

    public string $pdfNote = '';

    public $pdfUpload = null;

    public bool $pdfModalOpen = false;

    public bool $pdfNameInvalid = false;

    /** @var list<array{path: string, name: string, salvo: bool, note: string}> */
    public array $stagedPdfs = [];

    /** @var list<array{at: string, user: string, action: string}> */
    public array $draftHistory = [];

    public ?string $previewName = null;

    public string $previewUrl = '';

    public string $new_document_type = 'cc';

    public string $new_document_number = '';

    public string $new_client_name = '';

    public string $new_phone = '';

    public ?int $new_class = null;

    public ?int $new_brand = null;

    public ?int $new_caliber = null;

    public string $new_permit = '';

    public string $new_serial = '';

    public string $notice = '';

    public function mount(?Order $order = null, ?OrderRepository $orders = null): void
    {
        $this->authorizeView('orders');
        $this->readonly = ! auth()->user()->canManageModule('orders');
        $this->ordered_at = now()->toDateString();
        $this->payDate = now()->toDateString();

        if (! $order?->exists) {
            $this->suggestOrderNumber($orders ?? app(OrderRepository::class));
            $this->draftHistory[] = [
                'at' => now()->format('d/m/Y H:i'),
                'user' => (string) auth()->user()->name,
                'action' => 'Orden creada',
            ];

            return;
        }

        $order->load(['items', 'payments', 'documents', 'client', 'weapon.weaponClass', 'weapon.brand', 'weapon.caliber']);
        $this->orderId = $order->id;
        $this->orderNumber = $order->code();
        $this->ordered_at = $order->ordered_at->toDateString();
        $this->promised_at = $order->promised_at?->toDateString() ?? '';
        $this->delivered_at = $order->delivered_at?->toDateString() ?? '';
        $this->status = $order->status->value;
        $this->notes = (string) $order->notes;
        $this->cancel_reason = (string) $order->cancel_reason;
        $this->client_id = $order->client_id;
        $this->clientQuery = $order->client->name.' — '.$order->client->document_number;
        $this->weapon_id = $order->weapon_id;
        $this->weaponQuery = $order->weapon ? $this->weaponLabel($order->weapon) : '';
        $this->lines = $order->items->map(fn ($item) => [
            'catalog_item_id' => $item->catalog_item_id,
            'name' => $item->name,
            'category' => $item->category->value,
            'procedure_name' => $item->procedure_name,
            'quantity' => $item->quantity,
            'unit_price' => (float) $item->unit_price,
        ])->all();
        $this->payments = $order->payments->map(fn ($payment) => [
            'method' => $payment->method->value,
            'amount' => (float) $payment->amount,
            'paid_at' => $payment->paid_at->toDateString(),
            'reference' => (string) $payment->reference,
            'notes' => (string) $payment->notes,
        ])->all();
    }

    public function updatedOrderedAt(OrderRepository $orders): void
    {
        if ($this->orderId) {
            return;
        }

        $this->suggestOrderNumber($orders);
    }

    public function updatedClientQuery(): void
    {
        if (! $this->client_id) {
            return;
        }

        $client = Client::query()->find($this->client_id);
        $label = $client ? $client->name.' — '.$client->document_number : '';
        if (mb_strtolower(trim($this->clientQuery)) !== mb_strtolower($label)) {
            $this->client_id = null;
            $this->weapon_id = null;
            $this->weaponQuery = '';
        }
    }

    public function updatedWeaponQuery(): void
    {
        if (! $this->weapon_id) {
            return;
        }

        $weapon = Weapon::query()->with(['weaponClass', 'brand', 'caliber'])->find($this->weapon_id);
        $label = $weapon ? $this->weaponLabel($weapon) : '';
        if (mb_strtolower(trim($this->weaponQuery)) !== mb_strtolower($label)) {
            $this->weapon_id = null;
        }
    }

    public function chooseClient(int $id): void
    {
        $this->client_id = $id;
        $this->weapon_id = null;
        $this->weaponQuery = '';
        $client = Client::query()->find($id);
        $this->clientQuery = $client ? $client->name.' — '.$client->document_number : '';
    }

    public function chooseWeapon(int $id): void
    {
        $weapon = Weapon::query()->with(['weaponClass', 'brand', 'caliber'])->findOrFail($id);
        if ((int) $weapon->client_id !== (int) $this->client_id) {
            return;
        }
        $this->weapon_id = $weapon->id;
        $this->weaponQuery = $this->weaponLabel($weapon);
    }

    public function openLine(): void
    {
        $this->authorizeManage('orders');
        $this->lineKind = CatalogCategory::Mantenimiento->value;
        $this->syncLineItem();
        $this->lineQty = '1';
        $this->lineOpen = true;
    }

    public function updatedLineKind(): void
    {
        $this->syncLineItem();
    }

    public function updatedLineItemId(): void
    {
        $item = CatalogItem::query()->find($this->lineItemId);
        if ($item) {
            $this->linePrice = (string) $item->price;
        }
    }

    public function acceptLine(): void
    {
        $this->authorizeManage('orders');
        if (! $this->lineItemId || (int) $this->lineQty < 1) {
            return;
        }
        $this->addLine((int) $this->lineItemId);
        $index = array_key_last($this->lines);
        if ($index !== null) {
            $this->lines[$index]['quantity'] = (int) $this->lineQty;
            $this->lines[$index]['unit_price'] = (float) $this->linePrice;
        }
        $this->lineOpen = false;
    }

    public function addLine(int $catalogItemId): void
    {
        $this->authorizeManage('orders');
        $item = CatalogItem::query()->with('procedure')->findOrFail($catalogItemId);
        $this->lines[] = [
            'catalog_item_id' => $item->id,
            'name' => $item->name,
            'category' => $item->category->value,
            'procedure_name' => $item->procedure?->name,
            'quantity' => 1,
            'unit_price' => (float) $item->price,
        ];
    }

    public function removeLine(int $index): void
    {
        $this->authorizeManage('orders');
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function openAbono(): void
    {
        $this->authorizeManage('orders');
        if ($this->fichaPaidOff()) {
            return;
        }
        $this->payMode = 'abono';
        $this->payMethod = PaymentMethod::Efectivo->value;
        $this->payAmount = '';
        $this->payDate = now()->toDateString();
        $this->payReference = '';
        $this->payAsk = false;
        $this->payOpen = true;
    }

    public function openTotal(): void
    {
        $this->authorizeManage('orders');
        if ($this->fichaPaidOff()) {
            return;
        }
        $this->payMode = 'total';
        $this->payMethod = PaymentMethod::Efectivo->value;
        $this->payAmount = (string) max($this->balance(), 0);
        $this->payDate = now()->toDateString();
        $this->payReference = '';
        $this->payAsk = false;
        $this->payOpen = true;
    }

    public function askPay(): void
    {
        if ((float) $this->payAmount <= 0) {
            return;
        }
        $this->payAsk = true;
    }

    public function confirmPay(): void
    {
        $this->authorizeManage('orders');
        $value = (float) $this->payAmount;
        if ($value <= 0) {
            return;
        }
        $this->payments[] = [
            'method' => $this->payMethod,
            'amount' => $value,
            'paid_at' => $this->payDate ?: now()->toDateString(),
            'reference' => $this->payReference,
            'notes' => '',
        ];
        $this->payAsk = false;
        $this->payOpen = false;
    }

    public function createClient(ClientService $clients): void
    {
        $this->authorizeManage('orders');
        $client = $clients->save([
            'document_type' => $this->new_document_type,
            'document_number' => $this->new_document_number,
            'name' => $this->new_client_name,
            'phone' => $this->new_phone,
            'email' => null,
            'address' => null,
            'city' => null,
            'notes' => null,
            'is_active' => true,
        ]);
        $this->chooseClient($client->id);
        $this->clientReady = true;
        $this->reset(['new_document_number', 'new_client_name', 'new_phone']);
    }

    public function closeClient(): void
    {
        $this->clientOpen = false;
        $this->clientReady = false;
    }

    public function createWeapon(WeaponService $weapons): void
    {
        $this->authorizeManage('orders');
        $weapon = $weapons->save([
            'client_id' => $this->client_id,
            'weapon_class_id' => $this->new_class,
            'brand_id' => $this->new_brand,
            'caliber_id' => $this->new_caliber,
            'permit_number' => $this->new_permit,
            'serial_number' => $this->new_serial,
            'notes' => null,
            'is_active' => true,
        ]);
        $weapon->load(['weaponClass', 'brand', 'caliber']);
        $this->weapon_id = $weapon->id;
        $this->weaponQuery = $this->weaponLabel($weapon);
        $this->weaponReady = true;
        $this->reset(['new_permit', 'new_serial']);
    }

    public function closeWeapon(): void
    {
        $this->weaponOpen = false;
        $this->weaponReady = false;
    }

    public function updatedPdfUpload(): void
    {
        if ($this->pdfUpload === null) {
            return;
        }

        $this->authorizeManage('orders');

        try {
            $this->validate([
                'pdfUpload' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            ], [
                'pdfUpload.required' => 'Seleccione un PDF.',
                'pdfUpload.mimes' => 'El archivo debe ser PDF.',
                'pdfUpload.max' => 'El PDF supera el tamaño permitido.',
            ]);
        } catch (ValidationException $exception) {
            $this->resetPdfDraft();
            throw $exception;
        }

        $this->pdfName = '';
        $this->pdfNote = '';
        $this->pdfNameInvalid = false;
        $this->pdfModalOpen = true;
        $this->closePreview();
    }

    public function updatedPdfName(): void
    {
        if (trim($this->pdfName) !== '') {
            $this->pdfNameInvalid = false;
        }
    }

    public function cancelPdf(): void
    {
        $this->resetPdfDraft();
    }

    public function savePdf(OrderService $orders): void
    {
        $this->persistPdf($orders, false);
    }

    public function renamePdf(OrderService $orders): void
    {
        if (trim($this->pdfName) === '') {
            $this->pdfNameInvalid = true;

            return;
        }

        $this->persistPdf($orders, true);
    }

    private function persistPdf(OrderService $orders, bool $rename): void
    {
        $this->authorizeManage('orders');
        $this->validate([
            'pdfUpload' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'pdfUpload.required' => 'Seleccione un PDF.',
        ]);

        $original = trim((string) $this->pdfUpload->getClientOriginalName());
        $original = $original !== '' ? $original : 'documento.pdf';
        $typed = trim($this->pdfName);

        if ($rename && $typed === '') {
            $this->pdfNameInvalid = true;

            return;
        }

        $name = $rename ? $typed : $original;
        $note = trim($this->pdfNote);
        $kind = DocumentKind::Orden;

        if ($this->orderId) {
            $order = Order::query()->findOrFail($this->orderId);
            $orders->storeDocument($order, $this->pdfUpload, $kind, $name, $note, true);
        } else {
            $path = $this->pdfUpload->store('ordenes/tmp/'.auth()->id(), 'local');
            $this->stagedPdfs[] = [
                'path' => $path,
                'name' => $name,
                'salvo' => false,
                'note' => $note,
            ];
            $this->draftHistory[] = [
                'at' => now()->format('d/m/Y H:i'),
                'user' => (string) auth()->user()->name,
                'action' => $this->pdfSummary(false, $name, false, $note),
            ];
            $this->rememberStaged();
        }

        $this->resetPdfDraft();
    }

    public function deleteDocument(int $documentId, OrderService $orders): void
    {
        $actor = auth()->user();
        abort_unless($actor->canManageModule('orders'), 403);
        $order = Order::query()->findOrFail($this->orderId);
        $document = OrderDocument::query()->findOrFail($documentId);
        $orders->deleteDocument($order, $document, $actor);
        $this->closePreview();
    }

    public function deleteStaged(int $index): void
    {
        abort_unless(auth()->user()->canManageModule('orders'), 403);
        $staged = $this->stagedPdfs[$index] ?? null;
        if (! $staged) {
            return;
        }
        Storage::disk('local')->delete($staged['path']);
        unset($this->stagedPdfs[$index]);
        $this->stagedPdfs = array_values($this->stagedPdfs);
        $this->rememberStaged();
        $this->previewUrl = '';
        $this->previewName = null;
        $this->draftHistory[] = [
            'at' => now()->format('d/m/Y H:i'),
            'user' => (string) auth()->user()->name,
            'action' => 'PDF eliminado · '.$staged['name'],
        ];
    }

    public function downloadStaged(int $index): StreamedResponse
    {
        $this->authorizeView('orders');
        $staged = $this->stagedPdfs[$index] ?? null;
        abort_unless($staged && Storage::disk('local')->exists($staged['path']), 404);

        return Storage::disk('local')->download($staged['path'], $staged['name']);
    }

    public function save(OrderService $orders): void
    {
        $this->authorizeManage('orders');
        if ($this->orderId) {
            $stored = Order::query()->findOrFail($this->orderId);
            $this->ordered_at = $stored->ordered_at->toDateString();
            $this->promised_at = $stored->promised_at?->toDateString() ?? '';
            $this->client_id = $stored->client_id;
            $this->weapon_id = $stored->weapon_id;
        }
        if ($this->fichaPaidOff()) {
            return;
        }
        $rules = [
            'ordered_at' => ['required', 'date'],
            'client_id' => ['required', 'integer'],
            'weapon_id' => ['required', 'integer'],
            'status' => ['required'],
        ];
        if (! $this->orderId) {
            $rules['orderNumber'] = ['required', 'regex:/^\d{1,10}$/'];
        }
        $this->validate($rules, [
            'client_id.required' => 'Seleccione un cliente.',
            'weapon_id.required' => 'Seleccione el arma.',
            'orderNumber.required' => 'Indique el número de orden.',
            'orderNumber.regex' => 'Indique un número de orden válido.',
        ]);

        $order = $orders->save([
            'number' => $this->orderId ? null : (int) $this->orderNumber,
            'ordered_at' => $this->ordered_at,
            'promised_at' => $this->promised_at,
            'delivered_at' => $this->delivered_at,
            'status' => $this->status,
            'notes' => $this->notes,
            'cancel_reason' => $this->cancel_reason,
            'client_id' => $this->client_id,
            'weapon_id' => $this->weapon_id,
            'lines' => $this->lines,
            'payments' => $this->payments,
        ], $this->orderId ? Order::query()->findOrFail($this->orderId) : null, auth()->user());

        foreach ($this->stagedPdfs as $staged) {
            $orders->storeStaged(
                $order,
                $staged['path'],
                $staged['salvo'] ? DocumentKind::Salvoconducto : DocumentKind::Orden,
                $staged['name'],
                $staged['note'],
            );
        }
        $this->stagedPdfs = [];
        session()->forget('order_staged_pdfs');

        session()->flash('ok', 'Orden '.$order->code().' guardada.');
        $this->redirect(route('orders.edit', $order, false), navigate: false);
    }

    public function render(ClientRepository $clients, CatalogItemRepository $catalog)
    {
        $order = $this->orderId ? Order::query()->with('documents')->find($this->orderId) : null;
        $needle = mb_strtolower(trim($this->clientQuery));
        $selectedClient = $this->client_id ? Client::query()->find($this->client_id) : null;
        $selectedLabel = $selectedClient ? mb_strtolower($selectedClient->name.' — '.$selectedClient->document_number) : '';
        $weapons = $this->client_id
            ? Weapon::query()->with(['weaponClass', 'brand', 'caliber'])->where('client_id', $this->client_id)->where('is_active', true)->orderBy('serial_number')->get()
            : collect();
        $weaponNeedle = mb_strtolower(trim($this->weaponQuery));
        $selectedWeapon = $weapons->firstWhere('id', $this->weapon_id);
        $weaponLabel = $selectedWeapon ? mb_strtolower($this->weaponLabel($selectedWeapon)) : '';
        $weaponHits = $weaponNeedle !== '' && $weaponNeedle !== $weaponLabel
            ? $weapons->filter(function (Weapon $weapon) use ($weaponNeedle): bool {
                $blob = mb_strtolower(implode(' ', array_filter([
                    $weapon->permit_number,
                    $weapon->serial_number,
                    $weapon->brand?->name,
                ])));

                return str_contains($blob, $weaponNeedle);
            })->take(8)->values()
            : collect();

        $history = $order
            ? AuditLog::query()->with('user')->where('auditable_type', $order->getMorphClass())->where('auditable_id', $order->id)->orderBy('created_at')->orderBy('id')->get()
            : collect();

        return view('livewire.orders.editor', [
            'order' => $order,
            'clientHits' => $needle !== '' && $needle !== $selectedLabel ? $clients->search($this->clientQuery) : collect(),
            'weaponHits' => $weaponHits,
            'catalog' => $catalog->active()->groupBy(fn (CatalogItem $item) => $item->category->value),
            'statuses' => OrderStatus::cases(),
            'methods' => PaymentMethod::cases(),
            'categories' => CatalogCategory::cases(),
            'documentTypes' => ClientDocumentType::cases(),
            'classes' => WeaponClass::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'calibers' => Caliber::query()->where('is_active', true)->orderBy('name')->get(),
            'history' => $history,
            'subtotal' => collect($this->lines)->sum(fn ($line) => (float) $line['unit_price'] * (int) $line['quantity']),
            'paid' => collect($this->payments)->sum(fn ($payment) => (float) $payment['amount']),
            'canDeleteDocuments' => (bool) auth()->user()->canManageModule('orders'),
        ]);
    }

    public function showPreviewDocument(int $documentId): void
    {
        $this->authorizeView('orders');
        $document = OrderDocument::query()->findOrFail($documentId);
        abort_unless($this->orderId && (int) $document->order_id === (int) $this->orderId, 404);
        $this->previewName = $document->original_name;
        $this->previewUrl = route('orders.document', $document).'?ver=1';
    }

    public function showPreviewStaged(int $index): void
    {
        $this->authorizeView('orders');
        $staged = $this->stagedPdfs[$index] ?? null;
        abort_unless(is_array($staged), 404);
        $this->rememberStaged();
        $this->previewName = (string) $staged['name'];
        $this->previewUrl = url('/ordenes/pdf-pendiente/'.$index);
    }

    public function closePreview(): void
    {
        $this->previewUrl = '';
        $this->previewName = null;
    }

    private function resetPdfDraft(): void
    {
        $this->pdfUpload = null;
        $this->pdfName = '';
        $this->pdfNote = '';
        $this->pdfModalOpen = false;
        $this->pdfNameInvalid = false;
    }

    private function rememberStaged(): void
    {
        session(['order_staged_pdfs' => $this->stagedPdfs]);
    }

    public function weaponLabel(Weapon $weapon): string
    {
        return trim($weapon->summary().' · '.($weapon->permit_number ?: 's/n'));
    }

    public function displayOrderNumber(): string
    {
        $number = (int) preg_replace('/\D+/', '', $this->orderNumber);

        return $number > 0 ? (string) $number : '';
    }

    private function suggestOrderNumber(OrderRepository $orders): void
    {
        $year = (int) \Illuminate\Support\Carbon::parse($this->ordered_at !== '' ? $this->ordered_at : now())->year;
        $next = (string) $orders->nextNumber($year);
        if ($this->orderNumber === '' || $this->orderNumber === $this->suggestedOrderNumber) {
            $this->orderNumber = $next;
        }
        $this->suggestedOrderNumber = $next;
    }

    private function fichaPaidOff(): bool
    {
        return $this->orderId !== null && $this->balance() <= 0;
    }

    private function balance(): float
    {
        $subtotal = collect($this->lines)->sum(fn ($line) => (float) $line['unit_price'] * (int) $line['quantity']);
        $paid = collect($this->payments)->sum(fn ($payment) => (float) $payment['amount']);

        return max($subtotal - $paid, 0);
    }

    private function syncLineItem(): void
    {
        $item = CatalogItem::query()->where('category', $this->lineKind)->where('is_active', true)->orderBy('name')->first();
        $this->lineItemId = $item?->id;
        $this->linePrice = $item ? (string) $item->price : '';
    }

    private function pdfSummary(bool $duringProcess, string $name, bool $salvo, string $note): string
    {
        $summary = 'PDF adjunto '.($duringProcess ? 'durante el proceso' : 'en el alta').' · '.$name;
        if ($salvo) {
            $summary .= ' · salvoconducto';
        }
        if ($note !== '') {
            $summary .= ' · '.$note;
        }

        return $summary;
    }
}
