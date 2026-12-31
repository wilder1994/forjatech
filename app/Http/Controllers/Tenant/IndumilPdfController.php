<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Contracts\Repositories\OrderRepository;
use App\Http\Controllers\Controller;
use App\Models\ShopSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

final class IndumilPdfController extends Controller
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function __invoke(): Response
    {
        abort_unless(auth()->user()?->canViewModule('indumil'), 403);

        $ids = array_filter(array_map('intval', explode(',', (string) request('ids'))));
        $rows = $this->orders->indumil([
            'q' => request('q'),
            'from' => request('from'),
            'to' => request('to'),
            'month' => request('month'),
            'year' => request('year'),
            'weapon_class_id' => request('weapon_class_id'),
            'brand_id' => request('brand_id'),
            'caliber_id' => request('caliber_id'),
            'procedure_id' => request('procedure_id'),
        ], $ids === [] ? null : $ids);

        $shop = ShopSetting::current();

        $pdf = Pdf::loadView('pdf.indumil', [
            'orders' => $rows,
            'shop' => $shop->trade_name,
            'logo' => $shop->logoDataUri(),
            'generated' => now()->locale('es')->isoFormat('D MMMM YYYY HH:mm'),
        ])->setPaper('letter', 'landscape');

        return $pdf->download('reporte-indumil.pdf');
    }
}
