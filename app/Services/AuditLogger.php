<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class AuditLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(string $action, Model $model, string $summary, array $properties = [], ?User $actor = null): void
    {
        $actor ??= auth()->user();

        AuditLog::query()->create([
            'user_id' => $actor?->id,
            'action' => $action,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'summary' => $actor instanceof User && $actor->isSupport()
                ? 'Sistema: '.$summary
                : $summary,
            'properties' => $properties === [] ? null : $properties,
            'ip' => request()->ip(),
        ]);
    }
}
