<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Livewire\Concerns\AuthorizesModules;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\Procedure;
use App\Models\ShopSetting;
use App\Models\Tenant;
use App\Models\WeaponClass;
use App\Services\AuditLogger;
use App\Services\LegacyWorkbookImporter;
use App\Services\ReferenceCatalogService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
final class Workshop extends Component
{
    use AuthorizesModules;
    use WithFileUploads;

    public string $tab = 'taller';

    public string $legal_name = '';

    public string $trade_name = '';

    public string $nit = '';

    public string $tagline = '';

    public string $address = '';

    public string $city = '';

    public string $phone = '';

    public string $email = '';

    public $logo;

    public string $catalogType = 'clase';

    public string $catalogName = '';

    public bool $catalogActive = true;

    public ?int $catalogId = null;

    public string $license_ends_at = '';

    public string $license_status = 'active';

    public $workbook;

    public string $notice = '';

    public function mount(): void
    {
        $this->authorizeView('settings');
        $shop = ShopSetting::current();
        $this->legal_name = $shop->legal_name;
        $this->trade_name = $shop->trade_name;
        $this->nit = (string) $shop->nit;
        $this->tagline = (string) $shop->tagline;
        $this->address = (string) $shop->address;
        $this->city = (string) $shop->city;
        $this->phone = (string) $shop->phone;
        $this->email = (string) $shop->email;
        $tenant = tenant();
        if ($tenant instanceof Tenant) {
            $this->license_ends_at = $tenant->license_ends_at?->toDateString() ?? '';
            $this->license_status = (string) $tenant->status;
        }

        $this->notice = (string) session('notice', '');
    }

    public function openTab(string $tab): void
    {
        $this->tab = $tab;
        if (in_array($tab, ['clase', 'marca', 'calibre', 'procedimiento'], true)) {
            $this->catalogType = $tab;
            $this->catalogId = null;
            $this->catalogName = '';
            $this->catalogActive = true;
        }
    }

    public function saveShop(AuditLogger $audit): void
    {
        $this->authorizeManage('settings');
        $this->validate([
            'legal_name' => ['required', 'string', 'max:160'],
            'trade_name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ], [
            'logo.image' => 'El logo debe ser una imagen.',
            'logo.max' => 'El logo supera 4 MB.',
        ]);

        $shop = ShopSetting::current();
        $shop->fill([
            'legal_name' => $this->legal_name,
            'trade_name' => $this->trade_name,
            'nit' => $this->nit ?: null,
            'tagline' => $this->tagline ?: null,
            'address' => $this->address ?: null,
            'city' => $this->city ?: null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
        ]);

        $storedLogo = false;
        if ($this->logo) {
            if ($shop->logo_path) {
                Storage::disk('local')->delete($shop->logo_path);
            }
            $shop->logo_path = $this->logo->store('marca', 'local');
            $this->logo = null;
            $storedLogo = true;
        }

        $shop->save();
        $audit->record('shop.updated', $shop, 'Datos del taller actualizados');

        if ($storedLogo) {
            session()->flash('notice', 'Datos del taller guardados.');
            $this->redirect(route('settings'));

            return;
        }

        $this->notice = 'Datos del taller guardados.';
    }

    public function saveCroppedLogo(string $data, string $slot, AuditLogger $audit): void
    {
        $this->authorizeManage('settings');
        $slot = $slot === 'header' ? 'header' : 'logo';
        $column = $slot === 'header' ? 'header_path' : 'logo_path';
        if (! str_starts_with($data, 'data:image/png;base64,')) {
            return;
        }

        $binary = base64_decode(substr($data, 22), true);
        if ($binary === false || strlen($binary) < 32 || strlen($binary) > 4 * 1024 * 1024) {
            return;
        }

        $shop = ShopSetting::current();
        if ($shop->{$column}) {
            Storage::disk('local')->delete($shop->{$column});
        }

        $path = 'marca/'.$slot.'-'.now()->format('YmdHis').'.png';
        Storage::disk('local')->put($path, $binary);
        $shop->{$column} = $path;
        $shop->save();
        $audit->record('shop.updated', $shop, $slot === 'header' ? 'Header del taller actualizado' : 'Logo del taller actualizado');
        session()->flash('notice', $slot === 'header' ? 'Header guardado.' : 'Logo guardado.');
        $this->redirect(route('settings'));
    }

    public function editCatalog(string $type, int $id): void
    {
        $this->authorizeManage('settings');
        $record = $this->catalogQuery($type)->findOrFail($id);
        $this->catalogType = $type;
        $this->catalogId = $record->id;
        $this->catalogName = $record->name;
        $this->catalogActive = $record->is_active;
        $this->tab = $type;
    }

    public function saveCatalog(ReferenceCatalogService $catalogs): void
    {
        $this->authorizeManage('settings');
        $this->validate(['catalogName' => ['required', 'string', 'max:80']]);
        $catalogs->save($this->catalogType, [
            'name' => $this->catalogName,
            'is_active' => $this->catalogActive,
        ], $this->catalogId);
        $this->reset(['catalogId', 'catalogName']);
        $this->catalogActive = true;
        $this->notice = 'Catálogo actualizado.';
    }

    public function deleteCatalog(string $type, int $id, ReferenceCatalogService $catalogs): void
    {
        $this->authorizeManage('settings');
        $catalogs->delete($type, $id);
        $this->notice = 'Registro eliminado.';
    }

    public function saveLicense(): void
    {
        abort_unless(auth()->user()?->isSupport(), 403);
        $tenant = tenant();
        abort_unless($tenant instanceof Tenant, 404);
        $tenant->update([
            'status' => $this->license_status,
            'license_ends_at' => $this->license_ends_at ?: null,
        ]);
        $this->notice = 'Licencia actualizada.';
    }

    public function importWorkbook(LegacyWorkbookImporter $importer): void
    {
        $this->authorizeManage('settings');
        $this->validate(['workbook' => ['required', 'file', 'mimes:xlsx,xlsm,xls', 'max:20480']]);
        $result = $importer->import($this->workbook);
        $this->workbook = null;
        $this->notice = "Importación lista: {$result['orders']} órdenes, {$result['clients']} clientes nuevos, {$result['skipped']} filas omitidas.";
    }

    public function render()
    {
        $shop = ShopSetting::current();

        return view('livewire.settings.workshop', [
            'logoUrl' => $shop->logo_path ? url('/marca/logo').'?v='.$shop->updated_at?->getTimestamp() : '',
            'headerUrl' => $shop->header_path ? url('/marca/header').'?v='.$shop->updated_at?->getTimestamp() : '',
            'classes' => WeaponClass::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'calibers' => Caliber::query()->orderBy('name')->get(),
            'procedures' => Procedure::query()->orderBy('name')->get(),
            'canManage' => auth()->user()->canManageModule('settings'),
            'isSupport' => auth()->user()->isSupport(),
            'tenant' => tenant(),
        ]);
    }

    private function catalogQuery(string $type)
    {
        return match ($type) {
            'clase' => WeaponClass::query(),
            'marca' => Brand::query(),
            'calibre' => Caliber::query(),
            'procedimiento' => Procedure::query(),
            default => WeaponClass::query(),
        };
    }
}
