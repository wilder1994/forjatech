<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Contracts\Repositories\OrderRepository;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exports\OrderBoardExport;
use App\Exports\OrderBoardTemplate;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Order;
use App\Models\Procedure;
use App\Models\WeaponClass;
use App\Services\OrderImportService;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('layouts.app')]
final class Board extends Component
{
    use AuthorizesModules;
    use WithFileUploads;
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $month = '';

    #[Url]
    public string $weapon_class_id = '';

    #[Url]
    public string $brand_id = '';

    #[Url]
    public string $caliber_id = '';

    #[Url]
    public string $procedure_id = '';

    #[Url]
    public string $payment_method = '';

    #[Url]
    public string $year = '';

    #[Url]
    public string $exclude_anulado = '';

    public bool $filtersOpen = false;

    public string $openFilter = '';

    public string $filterSearch = '';

    public string $sort = '';

    public string $sortDir = 'desc';

    /** @var array<string, list<string>> */
    public array $columnFilters = [];

    /** @var list<string> */
    public array $draftValues = [];

    public bool $importOpen = false;

    public bool $previewOpen = false;

    public mixed $workbook = null;

    /** @var list<array<string, mixed>> */
    public array $importRows = [];

    public string $importNotice = '';

    public function mount(): void
    {
        $this->authorizeView('orders');
    }

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function applyFilters(): void
    {
        $this->filtersOpen = false;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['status', 'from', 'to', 'month', 'year', 'exclude_anulado', 'weapon_class_id', 'brand_id', 'caliber_id', 'procedure_id', 'payment_method', 'q', 'columnFilters', 'sort', 'sortDir', 'openFilter', 'filterSearch', 'draftValues']);
        $this->sortDir = 'desc';
        $this->filtersOpen = false;
        $this->resetPage();
    }

    public function toggleColumnFilter(string $column, OrderRepository $orders): void
    {
        if ($this->openFilter === $column) {
            $this->closeColumnFilter();

            return;
        }

        $this->openFilter = $column;
        $this->filterSearch = '';
        $available = array_column($orders->columnValues($this->filters(), $column), 'value');
        $this->draftValues = $this->columnFilters[$column] ?? $available;
    }

    public function closeColumnFilter(): void
    {
        $this->openFilter = '';
        $this->filterSearch = '';
        $this->draftValues = [];
    }

    public function toggleDraftValue(string $value): void
    {
        if (in_array($value, $this->draftValues, true)) {
            $this->draftValues = array_values(array_filter(
                $this->draftValues,
                fn (string $item): bool => $item !== $value,
            ));

            return;
        }

        $this->draftValues[] = $value;
    }

    public function toggleDraftAll(OrderRepository $orders): void
    {
        $available = array_column($orders->columnValues($this->filters(), $this->openFilter), 'value');
        $this->draftValues = count($this->draftValues) === count($available) ? [] : $available;
    }

    public function applyColumnFilter(OrderRepository $orders): void
    {
        if ($this->openFilter === '') {
            return;
        }

        $available = array_column($orders->columnValues($this->filters(), $this->openFilter), 'value');
        $selected = array_values(array_intersect($available, $this->draftValues));

        if ($selected === [] || count($selected) === count($available)) {
            unset($this->columnFilters[$this->openFilter]);
        } else {
            $this->columnFilters[$this->openFilter] = $selected;
        }

        $this->closeColumnFilter();
        $this->resetPage();
    }

    public function clearColumnFilter(): void
    {
        if ($this->openFilter !== '') {
            unset($this->columnFilters[$this->openFilter]);
        }

        $this->closeColumnFilter();
        $this->resetPage();
    }

    public function sortColumn(string $column, string $direction): void
    {
        $this->sort = $column;
        $this->sortDir = $direction === 'asc' ? 'asc' : 'desc';
        $this->closeColumnFilter();
        $this->resetPage();
    }

    public function pick(string $term): void
    {
        $this->q = $term;
        $this->resetPage();
    }

    public function destroy(int $orderId, OrderService $orders): void
    {
        $this->authorizeManage('orders');
        $order = Order::query()->findOrFail($orderId);
        $orders->delete($order);
        session()->flash('ok', 'Orden '.$order->code().' eliminada.');
    }

    public function export(OrderRepository $orders): BinaryFileResponse
    {
        $this->authorizeManage('orders');

        return Excel::download(
            new OrderBoardExport($orders->matching($this->filters())),
            'ordenes-servicio.xlsx',
        );
    }

    public function downloadFormat(): BinaryFileResponse
    {
        $this->authorizeManage('orders');

        return Excel::download(new OrderBoardTemplate(), 'formato-ordenes.xlsx');
    }

    public function openImport(): void
    {
        $this->authorizeManage('orders');
        $this->reset(['workbook', 'importRows', 'importNotice']);
        $this->previewOpen = false;
        $this->importOpen = true;
    }

    public function closeImport(): void
    {
        $this->reset(['workbook', 'importRows', 'importNotice']);
        $this->importOpen = false;
        $this->previewOpen = false;
    }

    public function updatedWorkbook(OrderImportService $import): void
    {
        $this->authorizeManage('orders');
        $this->validate([
            'workbook' => ['required', 'file', 'mimes:xlsx,xlsm,xls', 'max:20480'],
        ]);
        $this->showPreview($import->previewFile($this->workbook));
    }

    public function previewPaste(string $text, OrderImportService $import): void
    {
        $this->authorizeManage('orders');
        $this->showPreview($import->previewPaste($text));
    }

    public function loadImport(OrderImportService $import): void
    {
        $this->authorizeManage('orders');
        $result = $import->apply($this->importRows, auth()->user());
        $this->closeImport();
        session()->flash(
            'ok',
            "Importación lista: {$result['created']} creadas, {$result['updated']} actualizadas, {$result['unchanged']} sin cambios, {$result['skipped']} omitidas.",
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function showPreview(array $rows): void
    {
        $this->importRows = $rows;
        $this->importOpen = false;
        $this->previewOpen = true;
        $this->importNotice = $rows === [] ? 'El archivo no tiene filas para cargar.' : '';
    }

    public function render(OrderRepository $orders)
    {
        $filters = $this->filters();

        return view('livewire.orders.board', [
            'orders' => $orders->paginate($filters),
            'suggestions' => mb_strlen(trim($this->q)) >= 2 ? $orders->suggest($this->q, 6) : collect(),
            'columnOptions' => $this->openFilter !== '' ? $orders->columnValues($filters, $this->openFilter) : [],
            'filterColumns' => [
                'fecha' => 'Fecha',
                'orden' => 'Orden',
                'cliente' => 'Cliente',
                'documento' => 'Documento',
                'arma' => 'Arma',
                'serie' => 'Serie',
                'procedimiento' => 'Procedimiento',
                'valor' => 'Valor',
                'estado' => 'Estado',
            ],
            'statuses' => OrderStatus::cases(),
            'methods' => PaymentMethod::cases(),
            'classes' => WeaponClass::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'calibers' => Caliber::query()->where('is_active', true)->orderBy('name')->get(),
            'procedures' => Procedure::query()->where('is_active', true)->orderBy('name')->get(),
            'canManage' => auth()->user()->canManageModule('orders'),
            'activeFilters' => collect($filters)->except(['q', 'columns', 'sort', 'sort_dir'])->filter()->count() + count($this->columnFilters),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function filters(): array
    {
        return [
            'q' => $this->q,
            'status' => $this->status,
            'from' => $this->from,
            'to' => $this->to,
            'month' => $this->month,
            'weapon_class_id' => $this->weapon_class_id,
            'brand_id' => $this->brand_id,
            'caliber_id' => $this->caliber_id,
            'procedure_id' => $this->procedure_id,
            'payment_method' => $this->payment_method,
            'year' => $this->year,
            'exclude_anulado' => $this->exclude_anulado,
            'columns' => $this->columnFilters,
            'sort' => $this->sort,
            'sort_dir' => $this->sortDir,
        ];
    }
}
