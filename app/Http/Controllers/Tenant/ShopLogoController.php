<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

final class ShopLogoController extends Controller
{
    public function __invoke(Request $request, string $kind): Response
    {
        $column = $kind === 'header' ? 'header_path' : 'logo_path';
        $path = ShopSetting::current()->{$column};
        abort_unless(in_array($kind, ['logo', 'header'], true) && $path && Storage::disk('local')->exists($path), 404);

        $disk = Storage::disk('local');
        $modified = $disk->lastModified($path);
        $etag = '"'.sha1($path.'|'.$modified.'|'.$disk->size($path)).'"';
        $headers = [
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $modified).' GMT',
        ];

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, $headers);
        }

        return $disk->response($path, null, $headers);
    }
}
