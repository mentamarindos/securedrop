<?php

namespace App\Services;

use App\Models\AuditLog as AuditLogModel;
use App\Models\Secret;
use Illuminate\Http\Request;

/**
 * Append-only lifecycle ledger writer (spec: audit-log / design: Audit Log).
 *
 * Every secret lifecycle event (created | viewed | downloaded | deleted |
 * expired | failed_password) is recorded here with an ip_hash (never a raw
 * IP), the user agent, and any caller-supplied metadata. Rows are queryable by
 * owner via the secrets.secret_id -> owner_id join.
 *
 * NOTE: the helper lives in App\Services\AuditLog while the Eloquent model is
 * App\Models\AuditLog. Callers must import the service (e.g.
 * `use App\Services\AuditLog as Audit;`) — the model has no `record()` method.
 *
 * Slice 2 writes directly via this helper. A SecretAuditListener /
 * event-sourced variant (tasks T2.6) can be layered on top later without
 * changing call sites.
 */
final class AuditLog
{
    /**
     * @param  Secret|null  $secret   The vault row the event concerns (null for some system events).
     * @param  Request|null  $request  Incoming request; supplies ip_hash + ua when present.
     * @param  int|null  $userId  Acting authenticated user (owner on create/delete). Falls back to request user.
     * @param  array  $extra   Extra metadata merged into the `metadata` JSON column.
     */
    public static function record(
        string $event,
        ?Secret $secret = null,
        ?Request $request = null,
        ?int $userId = null,
        array $extra = []
    ): AuditLogModel {
        $metadata = [];

        if ($request instanceof Request) {
            // Hash the IP with the app key so we can count/throttle without
            // ever persisting a raw client address.
            $metadata['ip_hash'] = hash('sha256', $request->ip().config('app.key'));
            $metadata['ua'] = (string) $request->userAgent();
        }

        $metadata = array_merge($metadata, $extra);

        if ($userId === null && $request instanceof Request && $request->user()) {
            $userId = $request->user()->getAuthIdentifier();
        }

        return AuditLogModel::create([
            'secret_id' => $secret?->getKey(),
            'user_id' => $userId,
            'event' => $event,
            'metadata' => $metadata,
        ]);
    }
}
