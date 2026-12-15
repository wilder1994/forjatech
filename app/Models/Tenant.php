<?php

declare(strict_types=1);

namespace App\Models;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    /**
     * @return list<string>
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'plan',
            'status',
            'license_starts_at',
            'license_ends_at',
            'tagline',
            'created_at',
            'updated_at',
        ];
    }

    protected function casts(): array
    {
        return [
            'license_starts_at' => 'date',
            'license_ends_at' => 'date',
        ];
    }

    public function licenseIsOpen(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->license_ends_at === null) {
            return true;
        }

        return $this->license_ends_at->endOfDay()->isFuture() || $this->license_ends_at->isToday();
    }
}
