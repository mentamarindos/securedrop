<?php

namespace App\Jobs;

use App\Models\SecretFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Cleanup of temporary upload scratch space + dangling secret_files rows
 * (spec: secret-storage / Slice 7).
 *
 * Two responsibilities, both idempotent:
 *   1. Remove stale chunk part files under the upload disk (uploads/*.part)
 *      older than config('secretdrop.upload_ttl'). These are created by the
 *      resumable chunk uploader (Slice 3) and normally deleted on finalize; an
 *      abandoned/interrupted session leaves them behind.
 *   2. Remove any secret_files rows whose backing storage file is missing
 *      (e.g. deleted out-of-band). The DB row is an orphan with no ciphertext.
 *
 * Runs on the scheduler (routes/console.php -> everyFifteenMinutes()). Like
 * DeleteExpiredSecrets it runs synchronously (no ShouldQueue) so it works
 * without a dedicated worker in local dev.
 *
 * Logging is minimal (Log::info) — we deliberately do NOT write non-standard
 * events into the audit_logs ledger, keeping its event vocabulary clean.
 */
class DeleteOrphanUploads
{
    public function handle(): void
    {
        $uploadDisk = config('secretdrop.upload_disk', 'local');
        $ttl = (int) config('secretdrop.upload_ttl', 3600);
        $cutoff = now()->subSeconds($ttl);

        // 1) Stale upload chunk part files.
        $disk = Storage::disk($uploadDisk);

        foreach ($disk->files('uploads', true) as $file) {
            if (! preg_match('/\.part$/', $file)) {
                continue;
            }

            if ($disk->lastModified($file) < $cutoff->timestamp) {
                $disk->delete($file);
                Log::info('[DeleteOrphanUploads] removed stale upload chunk', [
                    'disk' => $uploadDisk,
                    'file' => $file,
                ]);
            }
        }

        // 2) secret_files rows pointing at missing storage.
        $fileDisk = config('secretdrop.file_disk', 'local');
        $fdisk = Storage::disk($fileDisk);

        foreach (SecretFile::query()->cursor() as $secretFile) {
            if (! $fdisk->exists($secretFile->path)) {
                $secretFile->delete();
                Log::info('[DeleteOrphanUploads] removed secret_files row with missing storage', [
                    'secret_file_id' => $secretFile->getKey(),
                    'path' => $secretFile->path,
                ]);
            }
        }
    }
}
