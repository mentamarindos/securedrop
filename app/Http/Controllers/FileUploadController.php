<?php

namespace App\Http\Controllers;

use App\Models\Secret;
use App\Models\SecretFile;
use App\Services\AuditLog as Audit;
use App\Services\FileUploadSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Resumable chunked file upload (spec: secret-storage / Slice 3).
 *
 * Protocol (all ciphertext — the server never sees plaintext or the key):
 *   1. POST /secrets/uploads/sessions
 *        -> creates the Secret vault row (optionally also storing a text
 *           payload ciphertext+iv encrypted with the same Layer-1 key) and
 *           returns { id, token }. The `token` is an opaque, server-validated
 *           upload-session token (see App\Services\FileUploadSession).
 *   2. PUT  /secrets/uploads/sessions/{token}/chunks/{index}
 *        -> appends one encrypted chunk (raw bytes) to
 *           storage/app/uploads/{token}/{index}.part on the configured disk.
 *   3. GET  /secrets/uploads/sessions/{token}/status
 *        -> returns the list of already-uploaded chunk indices (for resume).
 *   4. POST /secrets/uploads/sessions/{token}/finalize
 *        -> concatenates the chunks in index order, verifies each file's
 *           sha256 checksum, writes each file's blob to its final path, creates
 *           secret_files rows, and links them to the secret. Consumes the token.
 *
 * Each file blob is stored as `iv(12) || ciphertext` so the client can recover
 * the IV on download without an extra column. The DB stores only path/size/mime/
 * checksum; the key never leaves the client.
 */
class FileUploadController extends Controller
{
    private function uploadDisk(): string
    {
        return config('secretdrop.upload_disk', 'local');
    }

    private function finalDisk(): string
    {
        return config('secretdrop.file_disk', 'local');
    }

    public function createSession(Request $request)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'ciphertext' => ['nullable', 'string'],
            'iv' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'max:255'],
            'expiration' => ['required', Rule::in(['10min', '1h', '24h', '7d', '30d', 'custom'])],
            'maxViews' => ['required', Rule::in(['1', '3', '5', '10', 'unlimited'])],
            'burnAfterRead' => ['boolean'],
            'burnAfterDownload' => ['boolean'],
            'fileCount' => ['required', 'integer', 'min:1', 'max:'.(int) config('secretdrop.file_max_count', 10)],
        ]);

        $expiresAt = $this->resolveExpiresAt($data['expiration']);
        $maxViews = $data['maxViews'] === 'unlimited' ? null : (int) $data['maxViews'];
        $passwordHash = ! empty($data['password']) ? Hash::make($data['password']) : null;

        $secret = Secret::create([
            'owner_id' => $request->user()->getAuthIdentifier(),
            'title' => $data['title'] ?: null,
            'encrypted_payload' => $data['ciphertext'] ?: null,
            'iv' => $data['iv'] ?: null,
            'expires_at' => $expiresAt,
            'max_views' => $maxViews,
            'current_views' => 0,
            'password_hash' => $passwordHash,
            'wrapped_key' => null,
            'wrap_iv' => null,
            'salt' => null,
            'burn_after_read' => (bool) ($data['burnAfterRead'] ?? false),
            'burn_after_download' => (bool) ($data['burnAfterDownload'] ?? false),
        ]);

        // Audit the creation. Never logs the payload or the URL fragment.
        Audit::record('created', $secret, $request);

        $token = FileUploadSession::issue($secret);

        return response()->json([
            'id' => $secret->getKey(),
            'token' => $token,
        ]);
    }

    public function uploadChunk(Request $request, string $token, int $index)
    {
        $secret = FileUploadSession::resolve($token);
        if ($secret === null) {
            abort(403, 'Invalid or expired upload session.');
        }

        if ($index < 0 || $index > 1_000_000) {
            abort(422, 'Invalid chunk index.');
        }

        $maxChunk = (int) config('secretdrop.chunk_size', 2 * 1024 * 1024);
        $content = $request->getContent();

        if ($content === '' || $content === false) {
            abort(422, 'Empty chunk.');
        }
        if (strlen($content) > $maxChunk) {
            abort(422, 'Chunk exceeds maximum chunk size.');
        }

        $path = "uploads/{$token}/{$index}.part";
        Storage::disk($this->uploadDisk())->put($path, $content);

        return response()->json(['received' => $index]);
    }

    public function status(string $token)
    {
        $secret = FileUploadSession::resolve($token);
        if ($secret === null) {
            abort(403, 'Invalid or expired upload session.');
        }

        $uploaded = [];
        $dir = "uploads/{$token}";

        if (Storage::disk($this->uploadDisk())->exists($dir)) {
            foreach (Storage::disk($this->uploadDisk())->files($dir) as $file) {
                if (preg_match('/(\d+)\.part$/', basename($file), $m)) {
                    $uploaded[] = (int) $m[1];
                }
            }
        }

        sort($uploaded);

        return response()->json(['uploaded' => $uploaded]);
    }

    public function finalize(Request $request, string $token)
    {
        $secret = FileUploadSession::resolve($token);
        if ($secret === null) {
            abort(403, 'Invalid or expired upload session.');
        }

        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.(int) config('secretdrop.file_max_count', 10)],
            'files.*.mime' => ['required', 'string', 'max:255'],
            // +64 bytes headroom for the IV prefix (iv||ciphertext) so a file at
            // the exact limit isn't rejected by the 12-byte IV overhead.
            'files.*.size' => ['required', 'integer', 'min:1', 'max:'.(int) config('secretdrop.file_max_size', 25 * 1024 * 1024) + 64],
            'files.*.chunks' => ['required', 'integer', 'min:1'],
            'files.*.checksum' => ['required', 'string'],
            'total_checksum' => ['nullable', 'string'],
        ]);

        $uploadDisk = $this->uploadDisk();
        $dir = "uploads/{$token}";

        // Gather chunk files in global index order.
        $indexes = [];
        if (Storage::disk($uploadDisk)->exists($dir)) {
            foreach (Storage::disk($uploadDisk)->files($dir) as $file) {
                if (preg_match('/(\d+)\.part$/', basename($file), $m)) {
                    $indexes[] = (int) $m[1];
                }
            }
        }
        sort($indexes);

        if (count($indexes) === 0) {
            abort(422, 'No chunks were uploaded.');
        }

        // Reassemble the full ciphertext byte stream.
        $full = '';
        foreach ($indexes as $i) {
            $full .= Storage::disk($uploadDisk)->get("{$dir}/{$i}.part");
        }

        // Optional session-level integrity check over the concatenated stream.
        if (! empty($data['total_checksum']) && hash('sha256', $full) !== $data['total_checksum']) {
            abort(422, 'Total checksum mismatch.');
        }

        // Split the stream into per-file blobs by cumulative byte size and
        // verify each file's checksum (the authoritative per-file integrity).
        $offset = 0;
        $created = [];

        foreach ($data['files'] as $file) {
            $len = (int) $file['size'];
            $blob = substr($full, $offset, $len);

            if ($blob === false || strlen($blob) !== $len) {
                abort(422, 'File reassembly failed (size mismatch).');
            }
            if (hash('sha256', $blob) !== $file['checksum']) {
                abort(422, 'File checksum mismatch.');
            }

            $storedName = Str::random(40).'.enc';
            $storedPath = "secrets/{$secret->getKey()}/{$storedName}";
            Storage::disk($this->finalDisk())->put($storedPath, $blob);

            $row = SecretFile::create([
                'secret_id' => $secret->getKey(),
                'path' => $storedPath,
                'size' => $len,
                'mime' => $file['mime'],
                'checksum' => $file['checksum'],
            ]);

            $created[] = [
                'id' => $row->getKey(),
                'mime' => $file['mime'],
                'size' => $len,
            ];

            $offset += $len;
        }

        // Clean temp scratch and consume the session token.
        Storage::disk($uploadDisk)->deleteDirectory($dir);
        FileUploadSession::forget($token);

        return response()->json([
            'id' => $secret->getKey(),
            'files' => $created,
        ]);
    }

    private function resolveExpiresAt(string $expiration): ?string
    {
        if ($expiration === 'custom') {
            return now()->addDays(30);
        }

        $map = [
            '10min' => now()->addMinutes(10),
            '1h' => now()->addHour(),
            '24h' => now()->addDay(),
            '7d' => now()->addWeek(),
            '30d' => now()->addDays(30),
        ];

        return $map[$expiration] ?? now()->addDay();
    }
}
