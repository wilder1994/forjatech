<?php

declare(strict_types=1);

namespace App\Livewire\Indumil;

use App\Contracts\Repositories\OrderRepository;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Procedure;
use App\Models\WeaponClass;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
final class Report extends Component
{
    use AuthorizesModules;
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $month = '';

    #[Url]
    public string $year = '';

    #[Url]
    public string $weapon_class_id = '';

    #[Url]
    public string $brand_id = '';

    #[Url]
    public string $caliber_id = '';

    #[Url]
    public string $procedure_id = '';

    /** @var list<int> */
    public array $selected = [];

    public bool $filtersOpen = false;

    public function mount(): void
    {
        $this->authorizeView('indumil');
        if ($this->year === '') {
            $this->year = (string) now()->year;
        }
    }

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function download(): void
    {
        $params = array_filter([
            'q' => $this->q,
            'from' => $this->from,
            'to' => $this->to,
            'month' => $this->month,
            'year' => $this->year,
            'weapon_class_id' => $this->weapon_class_id,
            'brand_id' => $this->brand_id,
            'caliber_id' => $this->caliber_id,
            'procedure_id' => $this->procedure_id,
            'ids' => $this->selected === [] ? null : implode(',', $this->selected),
        ], fn ($value) => $value !== null && $value !== '');

        $this->redirect(route('indumil.pdf', $params, false), navigate: false);
    }

    public function render(OrderRepository $orders)
    {
        return view('livewire.indumil.report', [
            'orders' => $orders->paginate($this->filters()),
            'classes' => WeaponClass::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'calibers' => Caliber::query()->where('is_active', true)->orderBy('name')->get(),
            'procedures' => Procedure::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function filters(): array
    {
        return [
            'q' => $this->q,
            'from' => $this->from,
            'to' => $this->to,
            'month' => $this->month,
            'year' => $this->year,
            'weapon_class_id' => $this->weapon_class_id,
            'brand_id' => $this->brand_id,
            'caliber_id' => $this->caliber_id,
            'procedure_id' => $this->procedure_id,
            'exclude_anulado' => '1',
        ];
    }
}
