<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'key_hash',
        'masked_key',
        'scopes',
        'last_used_at',
    ];

    protected $casts = [
        'scopes' => 'array',
        'last_used_at' => 'datetime',
    ];

    /**
     * Generate a brand-new plaintext API key (shown to the user ONCE).
     *
     * Format: `sec_` + 64 URL-safe base64 characters (~48 bytes of CSPRNG
     * entropy). The server stores ONLY the SHA-256 hash of this string (see
     * createKey / ApiKeyAuth); the plaintext is returned exactly once at
     * creation time and then discarded.
     */
    public static function generatePlaintextKey(): string
    {
        return 'sec_'.rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    }

    /**
     * Build a zero-knowledge display mask from a plaintext key.
     *
     * We hash the plaintext and keep only the first 4 hex chars as a stable,
     * NON-REVERSIBLE hint so the UI can render `sec_••••abcd` without ever
     * persisting (or being able to recover) the real key. The same plaintext
     * always yields the same mask.
     */
    public static function maskFor(string $plaintextKey): string
    {
        return 'sec_••••'.substr(hash('sha256', $plaintextKey), 0, 4);
    }

    /**
     * Resolve an ApiKey from a presented Bearer token (Slice 6 auth).
     *
     * We look the row up by the SHA-256 hash of the token (the stored
     * `key_hash`). This is a one-way, queryable hash: we never store the raw
     * key, so we cannot `Hash::check` it; instead we hash the presented token
     * the same way and match by equality. Returns null when no row matches.
     */
    public static function findByToken(string $token): ?self
    {
        return static::where('key_hash', hash('sha256', $token))->first();
    }

    /**
     * Scope membership check (design requirement). Allowed values:
     * secrets:create | secrets:read | secrets:delete.
     */
    public function hasScope(string $scope): bool
    {
        return in_array($scope, (array) $this->scopes, true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
