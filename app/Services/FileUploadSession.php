<?php

namespace App\Services;

use App\Models\Secret;
use Illuminate\Support\Facades\Cache;

/**
 * Opaque, server-validated upload session token.
 *
 * A resumable chunk upload is authorized by a random opaque token (not the
 * secret id) bound to the target Secret row in the cache for a short TTL. The
 * token is unguessable (32 random bytes) and tamper-resistant because it only
 * resolves through the cache entry we created — there is no signed-payload to
 * forge. Chunk endpoints validate the token; finalize consumes it.
 *
 * Slice 3: files use the same Layer-1 dataKey as text. The token never carries
 * the key; the client keeps the key in the URL fragment and only ever sends
 * ciphertext chunks.
 */
final class FileUploadSession
{
    private const CACHE_PREFIX = 'secretdrop:upload:';

    /**
     * Issue an opaque upload-session token bound to a Secret.
     */
    public static function issue(Secret $secret, ?int $ttl = null): string
    {
        $ttl ??= (int) config('secretdrop.upload_ttl', 3600);
        $token = base64_encode(random_bytes(32));
        // URL-safe encoding so the token can travel in a path segment.
        $token = rtrim(strtr($token, '+/', '-_'), '=');

        Cache::put(self::CACHE_PREFIX.$token, [
            'secret_id' => $secret->getKey(),
            'issued_at' => now()->timestamp,
        ], now()->addSeconds($ttl));

        return $token;
    }

    /**
     * Resolve a token to its Secret, or null if missing/expired/forged.
     */
    public static function resolve(string $token): ?Secret
    {
        $data = Cache::get(self::CACHE_PREFIX.$token);

        if (! is_array($data) || empty($data['secret_id'])) {
            return null;
        }

        return Secret::find($data['secret_id']);
    }

    /**
     * Invalidate a session (e.g. after finalize or on abort).
     */
    public static function forget(string $token): void
    {
        Cache::forget(self::CACHE_PREFIX.$token);
    }
}
