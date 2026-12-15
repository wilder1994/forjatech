<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ShopSetting;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShopLogoController extends Controller
{
    public function __invoke(string $kind): StreamedResponse
    {
        $column = $kind === 'header' ? 'header_path' : 'logo_path';
        $path = ShopSetting::current()->{$column};
        abort_unless(in_array($kind, ['logo', 'header'], true) && $path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
