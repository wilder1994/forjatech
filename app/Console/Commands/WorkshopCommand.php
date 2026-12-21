<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\LicenseService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Throwable;

final class WorkshopCommand extends Command
{
    protected $signature = 'workshop {action : list, open o brand}';

    protected $description = 'Lista el taller, abre Forjatech o crea una marca blanca.';

    public function handle(LicenseService $licenses): int
    {
        $action = (string) $this->argument('action');

        try {
            if ($action === 'list') {
                $rows = Tenant::query()->with('domains')->orderBy('name')->get()->map(fn (Tenant $tenant): array => [
                    'id' => (string) $tenant->getTenantKey(),
                    'name' => (string) $tenant->name,
                    'host' => (string) $tenant->domains->first()?->domain,
                    'plan' => (string) $tenant->plan,
                    'status' => (string) $tenant->status,
                    'ends' => $tenant->license_ends_at?->toDateString(),
                ])->all();
                $this->line((string) json_encode(['ok' => true, 'workshops' => $rows], JSON_UNESCAPED_UNICODE));

                return self::SUCCESS;
            }

            $payload = $this->payload();
            $tenant = $action === 'open'
                ? $licenses->openProduct($payload)
                : $licenses->provision($payload);
            $this->line((string) json_encode([
                'ok' => true,
                'id' => (string) $tenant->getTenantKey(),
                'host' => (string) $tenant->domains->first()?->domain,
            ], JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            $this->line((string) json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE));

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->line((string) json_encode(['ok' => false, 'error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE));

            return self::FAILURE;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $raw = stream_get_contents(STDIN);
        $data = json_decode(is_string($raw) ? $raw : '', true);

        return is_array($data) ? $data : [];
    }
}
