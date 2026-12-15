<?php

declare(strict_types=1);

namespace App\Livewire\Catalog;

use App\Contracts\Repositories\CatalogItemRepository;
use App\Enums\CatalogCategory;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\CatalogItem;
use App\Models\Procedure;
use App\Services\CatalogItemService;
use App\Support\Access\ModuleAccess;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
final class Board extends Component
{
    use AuthorizesModules;
    use WithPagination;

    public string $category = '';

    #[Url]
    public string $q = '';

    #[Url]
    public string $active = '';

    public bool $formOpen = false;

    public ?int $editing = null;

    public string $name = '';

    public string $description = '';

    public string $price = '0';

    public ?int $procedure_id = null;

    public string $estimated_days = '';

    public string $finish = '';

    public string $coverage = '';

    public string $maintenance_kind = '';

    public string $component = '';

    public bool $is_active = true;

    public function mount(string $category): void
    {
        $this->category = $category;
        $this->authorizeView(ModuleAccess::moduleForCategory($category));
    }

    public function create(): void
    {
        $this->authorizeManage($this->module());
        $this->reset(['editing', 'name', 'description', 'estimated_days', 'finish', 'coverage', 'maintenance_kind', 'component']);
        $this->price = '0';
        $this->procedure_id = null;
        $this->is_active = true;
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage($this->module());
        $item = CatalogItem::query()->findOrFail($id);
        $this->editing = $item->id;
        $this->name = $item->name;
        $this->description = (string) $item->description;
        $this->price = (string) $item->price;
        $this->procedure_id = $item->procedure_id;
        $this->estimated_days = $item->estimated_days ? (string) $item->estimated_days : '';
        $this->finish = (string) $item->finish;
        $this->coverage = (string) $item->coverage;
        $this->maintenance_kind = (string) $item->maintenance_kind;
        $this->component = (string) $item->component;
        $this->is_active = $item->is_active;
        $this->formOpen = true;
    }

    public function save(CatalogItemService $catalog): void
    {
        $this->authorizeManage($this->module());
        $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $catalog->save(CatalogCategory::from($this->category), [
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'procedure_id' => $this->procedure_id,
            'estimated_days' => $this->estimated_days,
            'finish' => $this->finish,
            'coverage' => $this->coverage,
            'maintenance_kind' => $this->maintenance_kind,
            'component' => $this->component,
            'is_active' => $this->is_active,
        ], $this->editing ? CatalogItem::query()->findOrFail($this->editing) : null);

        $this->formOpen = false;
        session()->flash('ok', 'Servicio guardado.');
    }

    public function destroy(int $id, CatalogItemService $catalog): void
    {
        $this->authorizeManage($this->module());
        $catalog->delete(CatalogItem::query()->findOrFail($id));
        session()->flash('ok', 'Servicio eliminado.');
    }

    public function render(CatalogItemRepository $catalog)
    {
        $category = CatalogCategory::from($this->category);

        return view('livewire.catalog.board', [
            'line' => $category,
            'items' => $catalog->paginate($category, ['q' => $this->q, 'active' => $this->active]),
            'procedures' => Procedure::query()->where('is_active', true)->orderBy('name')->get(),
            'canManage' => auth()->user()->canManageModule($this->module()),
        ]);
    }

    private function module(): string
    {
        return ModuleAccess::moduleForCategory($this->category);
    }
}
