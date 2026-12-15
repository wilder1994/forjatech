<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Contracts\Repositories\OrderRepository;
use App\Exports\ClientOrdersExport;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ClientOrdersExportController extends Controller
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function __invoke(Client $client): BinaryFileResponse
    {
        abort_unless(auth()->user()?->canViewModule('clients'), 403);

        $ids = array_filter(array_map('intval', explode(',', (string) request('ids'))));
        $rows = $this->orders->forClient($client, [
            'q' => request('q'),
            'status' => request('status'),
        ], $ids === [] ? null : $ids);

        return Excel::download(new ClientOrdersExport($rows), 'historial-'.$client->document_number.'.xlsx');
    }
}
