<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ShopSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class WcodexBridge
{
    public function syncShop(ShopSetting $shop): void
    {
        $tenantId = (string) (tenant('id') ?: '');
        if ($tenantId === '') {
            return;
        }

        $this->post([
            'source_database' => 'forjatech_'.$tenantId,
            'source_table' => 'shop_settings',
            'source_key' => (int) $shop->id,
            'legal_name' => $shop->legal_name,
            'trade_name' => $shop->trade_name,
            'nit' => $shop->nit,
            'email' => $shop->email,
            'phone' => $shop->phone,
            'city' => $shop->city,
            'address' => $shop->address,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function post(array $payload): void
    {
        $secret = (string) config('wcodex.sync_secret');
        $base = rtrim((string) config('wcodex.panel_url'), '/');
        if ($secret === '' || $base === '') {
            Log::warning('WCodex sync skipped: missing panel URL or secret.');

            return;
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        try {
            Http::timeout(8)
                ->withHeaders([
                    'X-Wcodex-Timestamp' => $timestamp,
                    'X-Wcodex-Signature' => $signature,
                    'Accept' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($base.'/index.php?p=sync-ficha');
        } catch (\Throwable $e) {
            Log::warning('WCodex sync failed.', ['error' => $e->getMessage()]);
        }
    }
}
