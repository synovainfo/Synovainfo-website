<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Http\Request;

/**
 * Persists structured security & administrative audit events to `audit_logs`.
 * Fails silently if the table is unavailable so logging never breaks requests.
 */
class AuditLogger
{
    public static function record(
        string $action,
        string $resource,
        ?string $resourceId = null,
        array $details = [],
        ?string $userId = null,
        ?Request $request = null,
    ): void {
        $actorId = $userId ?? auth()->id();
        if (! $actorId) {
            return;
        }

        $req = $request ?? (app()->runningInConsole() ? null : request());

        try {
            AuditLog::create([
                'user_id' => $actorId,
                'action' => $action,
                'resource' => $resource,
                'resource_id' => $resourceId,
                'details' => $details ?: null,
                'ip_address' => $req?->ip(),
            ]);
        } catch (\Throwable $e) {
            // Never crash an operation if audit storage is unavailable.
        }
    }
}
