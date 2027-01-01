<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ShopSetting extends Model
{
    protected $fillable = [
        'legal_name',
        'trade_name',
        'nit',
        'tagline',
        'address',
        'city',
        'phone',
        'email',
        'logo_path',
        'header_path',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'legal_name' => (string) (tenant('name') ?: 'Armería'),
            'trade_name' => (string) (tenant('name') ?: 'Armería'),
            'tagline' => (string) (tenant('tagline') ?: 'Especializados en recubrimiento cerámico Cerakote'),
        ]);
    }

    public function logoDataUri(): ?string
    {
        if (! $this->logo_path || ! Storage::disk('local')->exists($this->logo_path)) {
            return null;
        }

        $mime = Storage::disk('local')->mimeType($this->logo_path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('local')->get($this->logo_path));
    }

    public function brandUrl(string $kind): string
    {
        $path = $kind === 'header' ? $this->header_path : $this->logo_path;
        if (! is_string($path) || $path === '') {
            return '';
        }

        return url('/marca/'.$kind).'?v='.rawurlencode(basename($path));
    }
}
