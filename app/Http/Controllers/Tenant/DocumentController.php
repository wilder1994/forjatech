<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\OrderDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentController extends Controller
{
    public function __invoke(OrderDocument $document): StreamedResponse
    {
        abort_unless(auth()->user()?->canViewModule('orders'), 403);

        if (request()->boolean('ver')) {
            return Storage::disk('local')->response($document->path, $document->original_name, [
                'Content-Disposition' => 'inline; filename="'.$document->original_name.'"',
            ]);
        }

        return Storage::disk('local')->download($document->path, $document->original_name);
    }
}
