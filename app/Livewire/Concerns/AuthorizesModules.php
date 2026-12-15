<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Support\Access\ModuleAccess;

trait AuthorizesModules
{
    protected function authorizeView(string $module): void
    {
        abort_unless(auth()->user()?->canViewModule($module), 403);
    }

    protected function authorizeManage(string $module): void
    {
        abort_unless(auth()->user()?->moduleLevel($module) === ModuleAccess::MANAGE || auth()->user()?->hasFullAccess(), 403);
    }
}
