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
            return $this->inline($document->path, $document->original_name);
        }

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function pending(int $index): StreamedResponse
    {
        abort_unless(auth()->user()?->canViewModule('orders'), 403);
        $staged = session('order_staged_pdfs.'.$index);
        $path = is_array($staged) ? (string) ($staged['path'] ?? '') : '';
        $name = is_array($staged) ? (string) ($staged['name'] ?? 'documento.pdf') : 'documento.pdf';
        $prefix = 'ordenes/tmp/'.auth()->id().'/';
        abort_unless($path !== '' && str_starts_with($path, $prefix) && Storage::disk('local')->exists($path), 404);

        return $this->inline($path, $name);
    }

    private function inline(string $path, string $name): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404);
        $safe = str_replace(['"', "\r", "\n"], '', $name);

        return Storage::disk('local')->response($path, $safe, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safe.'"',
        ]);
    }
}
