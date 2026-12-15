<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Contracts\Repositories\OrderRepository;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Order;
use App\Models\Procedure;
use App\Models\WeaponClass;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
final class Board extends Component
{
    use AuthorizesModules;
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

    public bool $filtersOpen = false;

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
        $this->reset(['status', 'from', 'to', 'month', 'weapon_class_id', 'brand_id', 'caliber_id', 'procedure_id', 'payment_method', 'q']);
        $this->filtersOpen = false;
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

    public function render(OrderRepository $orders)
    {
        $filters = $this->filters();

        return view('livewire.orders.board', [
            'orders' => $orders->paginate($filters),
            'suggestions' => mb_strlen(trim($this->q)) >= 2 ? $orders->suggest($this->q, 6) : collect(),
            'statuses' => OrderStatus::cases(),
            'methods' => PaymentMethod::cases(),
            'classes' => WeaponClass::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'calibers' => Caliber::query()->where('is_active', true)->orderBy('name')->get(),
            'procedures' => Procedure::query()->where('is_active', true)->orderBy('name')->get(),
            'canManage' => auth()->user()->canManageModule('orders'),
            'activeFilters' => collect($filters)->except('q')->filter()->count(),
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
        ];
    }
}
