<?php

namespace App\Jobs;

use App\Models\Secret;
use App\Models\SecretFile;
use App\Models\User;
use App\Notifications\SecretActivity;
use App\Services\AuditLog as Audit;
use Illuminate\Support\Facades\Storage;

/**
 * Purge expired secrets (spec: secret-management / Auto-expire; design:
 * Background Jobs & Scheduler).
 *
 * Runs on the scheduler (routes/console.php -> everyMinute()). For every secret
 * whose `expires_at` is in the past it:
 *   1. removes the backing ciphertext blobs from the configured file disk,
 *   2. deletes the secret_files rows,
 *   3. deletes the secret row,
 *   4. writes an `audit_logs` row with event `expired`,
 *   5. (optionally) notifies the owner via the queued SecretActivity notification.
 *
 * Idempotent / safe to re-run: a purged secret is gone, so a second pass finds
 * nothing to do. Missing storage files are ignored by Storage::delete, so a
 * partially-completed run can be safely retried.
 *
 * This job does NOT implement ShouldQueue — the scheduler runs it synchronously
 * (reliable in local dev without a running worker). The notification it
 * dispatches is itself queued, so owner mail never blocks the purge.
 */
class DeleteExpiredSecrets
{
    public function handle(): void
    {
        $fileDisk = config('secretdrop.file_disk', 'local');
        $now = now();

        Secret::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->orderBy('id')
            ->chunkById(200, function (Secret $secret) use ($fileDisk) {
                $title = $secret->title;
                $ownerId = $secret->owner_id;

                // (1+2) Remove backing ciphertext blobs, then the DB rows.
                // Idempotent: Storage::delete ignores already-missing files.
                foreach ($secret->files as $file) {
                    Storage::disk($fileDisk)->delete($file->path);
                    $file->delete();
                }

                // (3) Physical purge of the vault row.
                $secret->delete();

                // (4) Append-only ledger: system-initiated expiration.
                Audit::record('expired', $secret, null, $ownerId);

                // (5) Notify the owner (queued; non-blocking). The payload is
                // ONLY the non-secret title + event — never key material.
                if ($ownerId !== null) {
                    $owner = User::find($ownerId);
                    $owner?->notify(new SecretActivity('expired', $title));
                }
            });
    }
}
