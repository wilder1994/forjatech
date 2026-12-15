<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CatalogCategory;
use App\Enums\ClientDocumentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Caliber;
use App\Models\CatalogItem;
use App\Models\Client;
use App\Models\Order;
use App\Models\Procedure;
use App\Models\ShopSetting;
use App\Models\Weapon;
use App\Models\WeaponClass;
use App\Services\UserService;
use App\Support\Access\ModuleAccess;
use Illuminate\Database\Seeder;

class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        ShopSetting::query()->create([
            'legal_name' => (string) tenant('name'),
            'trade_name' => (string) tenant('name'),
            'tagline' => (string) (tenant('tagline') ?: 'Especializados en recubrimiento cerámico Cerakote'),
            'city' => 'Bogotá',
        ]);

        $classes = $this->names(WeaponClass::class, ['PISTOLA', 'REVOLVER', 'ESCOPETA', 'CARABINA']);
        $brands = $this->names(Brand::class, ['GLOCK', 'BERETTA', 'CZ', 'TAURUS', 'SIG SAUER', 'SMITH & WESSON', 'CORDOVA', 'JERICHO', 'INDUMIL']);
        $calibers = $this->names(Caliber::class, ['9MM', '.38', '.357', '.22', '.32', '12', '16', '20']);
        $procedures = $this->names(Procedure::class, [
            'MANTENIMIENTO GENERAL',
            'MANTENIMIENTO PREVENTIVO',
            'MANTENIMIENTO CORRECTIVO',
            'RECUBRIMIENTO CERAKOTE',
            'ARREGLO DEL SEGURO',
            'ARREGLO DEL MARTILLO',
        ]);

        $services = [
            [CatalogCategory::Personalizacion, 'Cerakote negro', 850000, $procedures['RECUBRIMIENTO CERAKOTE'], 'Negro', 'Completa'],
            [CatalogCategory::Personalizacion, 'Cerakote coyote', 920000, $procedures['RECUBRIMIENTO CERAKOTE'], 'Coyote', 'Corredera'],
            [CatalogCategory::Mantenimiento, 'Mantenimiento preventivo', 150000, $procedures['MANTENIMIENTO PREVENTIVO'], null, 'Preventivo'],
            [CatalogCategory::Mantenimiento, 'Mantenimiento general', 280000, $procedures['MANTENIMIENTO GENERAL'], null, 'General'],
            [CatalogCategory::Mantenimiento, 'Mantenimiento correctivo', 450000, $procedures['MANTENIMIENTO CORRECTIVO'], null, 'Correctivo'],
            [CatalogCategory::Reparacion, 'Arreglo del seguro', 180000, $procedures['ARREGLO DEL SEGURO'], 'Seguro', null],
            [CatalogCategory::Reparacion, 'Arreglo del martillo', 220000, $procedures['ARREGLO DEL MARTILLO'], 'Martillo', null],
        ];

        foreach ($services as [$category, $name, $price, $procedure, $extra, $kind]) {
            CatalogItem::query()->create([
                'category' => $category,
                'name' => $name,
                'price' => $price,
                'procedure_id' => $procedure,
                'estimated_days' => 3,
                'finish' => $category === CatalogCategory::Personalizacion ? $extra : null,
                'coverage' => $category === CatalogCategory::Personalizacion ? $kind : null,
                'maintenance_kind' => $category === CatalogCategory::Mantenimiento ? $kind : null,
                'component' => $category === CatalogCategory::Reparacion ? $extra : null,
                'is_active' => true,
            ]);
        }

        app(UserService::class)->createSupport(
            (string) env('SUPPORT_EMAIL', 'soporte@forjatech.test'),
            (string) env('SUPPORT_PASSWORD', 'Soporte2026*'),
        );

        if ((string) tenant('id') !== 'demo') {
            return;
        }

        app(UserService::class)->save([
            'name' => 'Colaborador de taller',
            'email' => 'taller@armeria.test',
            'password' => 'Taller2026*',
            'role' => UserRole::Colaborador->value,
            'is_active' => true,
        ], null, array_merge(ModuleAccess::defaultsForRole(UserRole::Colaborador->value), [
            'orders' => ModuleAccess::MANAGE,
        ]));

        $people = [
            ['1144200237', 'BRYAN CIFUENTES LOPEZ', ClientDocumentType::Cc],
            ['900576718', 'SJ SEGURIDAD PRIVADA LTDA', ClientDocumentType::Nit],
            ['82360252', 'LEDY MOSQUERA PEREA', ClientDocumentType::Cc],
            ['16160844', 'NELUBIN BUSTOS CLAVIJO', ClientDocumentType::Cc],
            ['890305124', 'RAMIREZ JIMENEZ Y CIA SAS', ClientDocumentType::Nit],
            ['18611296', 'JORGE MARIO DUQUE MUÑOZ', ClientDocumentType::Cc],
            ['6626308', 'HERMINSUL ANDRES MELO RINCON', ClientDocumentType::Cc],
            ['94523780', 'FELIPE ECHEVERRI FERREIRA', ClientDocumentType::Cc],
        ];

        $clients = [];
        foreach ($people as [$document, $name, $type]) {
            $clients[] = Client::query()->create([
                'document_type' => $type,
                'document_number' => $document,
                'name' => $name,
                'phone' => '300'.random_int(1000000, 9999999),
                'city' => 'Bogotá',
                'is_active' => true,
            ]);
        }

        $brandIds = array_values($brands);
        $classIds = array_values($classes);
        $caliberIds = array_values($calibers);
        $weapons = [];
        foreach ($clients as $index => $client) {
            $count = $client->document_type === ClientDocumentType::Nit ? 3 : 1;
            for ($i = 0; $i < $count; $i++) {
                $weapons[] = Weapon::query()->create([
                    'client_id' => $client->id,
                    'weapon_class_id' => $classIds[$i % count($classIds)],
                    'brand_id' => $brandIds[($index + $i) % count($brandIds)],
                    'caliber_id' => $caliberIds[($index + $i) % count($caliberIds)],
                    'permit_number' => 'P'.str_pad((string) (14000 + $index * 10 + $i), 7, '0', STR_PAD_LEFT),
                    'serial_number' => 'SN'.(22000 + $index * 10 + $i),
                    'is_active' => true,
                ]);
            }
        }

        $catalog = CatalogItem::query()->with('procedure')->get()->all();
        $statuses = [
            OrderStatus::Entregado, OrderStatus::Entregado, OrderStatus::Entregado,
            OrderStatus::EnProceso, OrderStatus::Pendiente, OrderStatus::Entregado,
        ];
        $number = 448;

        for ($n = 0; $n < 42; $n++) {
            $weapon = $weapons[$n % count($weapons)];
            $month = ($n % 12) + 1;
            $ordered = now()->setDate(2026, $month, min(27, ($n % 27) + 1));
            $status = $statuses[$n % count($statuses)];
            if ($n === 41) {
                $status = OrderStatus::Anulado;
            }
            $item = $catalog[$n % count($catalog)];
            $order = Order::query()->create([
                'number' => $number + $n,
                'year' => 2026,
                'client_id' => $weapon->client_id,
                'weapon_id' => $weapon->id,
                'ordered_at' => $ordered->toDateString(),
                'promised_at' => $ordered->copy()->addDays(4)->toDateString(),
                'delivered_at' => $status === OrderStatus::Entregado ? $ordered->copy()->addDays(3)->toDateString() : null,
                'status' => $status,
                'procedures_label' => (string) $item->procedure?->name,
                'subtotal' => $item->price,
                'cancel_reason' => $status === OrderStatus::Anulado ? 'Cliente desistió' : null,
            ]);
            $order->items()->create([
                'catalog_item_id' => $item->id,
                'category' => $item->category,
                'name' => $item->name,
                'procedure_name' => $item->procedure?->name,
                'quantity' => 1,
                'unit_price' => $item->price,
                'line_total' => $item->price,
            ]);
            if ($status === OrderStatus::Entregado) {
                $order->payments()->create([
                    'method' => $n % 2 === 0 ? PaymentMethod::Transferencia : PaymentMethod::Efectivo,
                    'amount' => $item->price,
                    'paid_at' => $ordered->toDateString(),
                ]);
            } elseif ($status === OrderStatus::EnProceso) {
                $order->payments()->create([
                    'method' => PaymentMethod::Efectivo,
                    'amount' => round(((float) $item->price) / 2, 2),
                    'paid_at' => $ordered->toDateString(),
                    'notes' => 'Abono',
                ]);
            }
        }
    }

    /**
     * @param  class-string<\App\Models\NamedCatalog>  $class
     * @param  list<string>  $names
     * @return array<string, int>
     */
    private function names(string $class, array $names): array
    {
        $ids = [];
        foreach ($names as $index => $name) {
            $ids[$name] = (int) $class::query()->create([
                'name' => $name,
                'is_active' => true,
                'sort' => $index,
            ])->id;
        }

        return $ids;
    }
}
