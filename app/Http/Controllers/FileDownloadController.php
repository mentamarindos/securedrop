<?php

namespace App\Http\Controllers;

use App\Models\Secret;
use App\Models\SecretFile;
use App\Models\SecretView;
use App\Services\AuditLog as Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Signed file download (spec: secret-storage / Slice 3).
 *
 * GET /s/{id}/files/{fileId} is a TEMPORARY SIGNED route (Laravel `signed`
 * middleware + URL::temporarySignedRoute, TTL ~60s). The server streams the
 * encrypted blob verbatim — it NEVER decrypts. The recipient's browser holds
 * the Layer-1 dataKey in the URL fragment and decrypts locally.
 *
 * Lifecycle enforced here:
 *   - expired secret            -> 410 + audit 'expired'
 *   - missing/foreign file       -> 404
 *   - password-protected secret  -> 403 until unlocked (Layer-2 is Slice 5; this
 *                                    is the same Layer-1 gate used for text)
 *   - successful download        -> secret_views row (download tracking) + audit
 *                                    'downloaded'; burn_after_download purges the
 *                                    file (and the secret when it was the last).
 *
 * Local dev (no Storage::temporaryUrl) streams via response()->download. For S3
 * production, swap to Storage::temporaryUrl (documented in SETUP.md).
 */
class FileDownloadController extends Controller
{
    private function ipHash(Request $request): string
    {
        return hash('sha256', $request->ip().config('app.key'));
    }

    public function download(Request $request, Secret $secret, SecretFile $file)
    {
        // The file must belong to the secret named in the URL.
        if ($file->secret_id !== $secret->getKey()) {
            abort(404, 'File not found.');
        }

        // (a) expired
        if ($secret->isExpired()) {
            Audit::record('expired', $secret, $request);
            abort(410, 'Secret expired.');
        }

        // (b) password gate (Layer-1; full Layer-2 wrapping is Slice 5).
        if ($secret->password_hash !== null && ! $request->session()->get('unlocked_secret_'.$secret->getKey())) {
            abort(403, 'This secret is password protected.');
        }

        $disk = config('secretdrop.file_disk', 'local');

        if (! Storage::disk($disk)->exists($file->path)) {
            abort(404, 'File not found.');
        }

        $fullPath = Storage::disk($disk)->path($file->path);
        $burn = $secret->burn_after_download;

        // Stream ciphertext as opaque bytes (the client decrypts with the
        // fragment key). Server never learns the plaintext or the key.
        $response = response()->download(
            $fullPath,
            $file->getKey().'.enc',
            [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );

        // For burn-after-download, delete the physical file only after it has
        // been fully streamed to the client.
        if ($burn) {
            $response->deleteFileAfterSend(true);
        }

        // Download tracking (secret_views) + audit 'downloaded'. The event lives
        // in audit_logs; the secret_views row records the occurrence + ip/ua.
        SecretView::create([
            'secret_id' => $secret->getKey(),
            'viewed_at' => now(),
            'ip_hash' => $this->ipHash($request),
            'user_agent' => (string) $request->userAgent(),
        ]);
        Audit::record('downloaded', $secret, $request, null, [
            'file_id' => $file->getKey(),
            'size' => $file->size,
        ]);

        // burn_after_download: purge the file; if it was the only one (or the
        // secret is flagged), purge the whole secret.
        if ($burn) {
            $remaining = $secret->files()->whereKeyNot($file->getKey())->count();
            $file->delete();

            if ($remaining === 0) {
                $secret->delete();
                Audit::record('deleted', $secret, $request, null, [
                    'reason' => 'burn_after_download',
                ]);
            }
        }

        return $response;
    }
}
