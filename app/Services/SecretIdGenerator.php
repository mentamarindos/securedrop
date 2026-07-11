<?php

namespace App\Services;

/**
 * Generates non-sequential, URL-safe secret identifiers with >=112 bits of
 * entropy (spec: secret-storage / secure-random-ids).
 *
 * Approach: 16 bytes from a CSPRNG (random_bytes) encoded as base64url with
 * padding stripped. 16 bytes = 128 bits of entropy, comfortably above the
 * 112-bit floor. base64url keeps the id safe inside a URL path segment.
 *
 * The Laravel `secrets.id` column is widened to 64 chars as a fallback
 * container; this generator — not an auto-increment — is the source of truth.
 */
final class SecretIdGenerator
{
    /** CSPRNG byte count. 16 bytes => 128 bits of entropy. */
    public const BYTE_LENGTH = 16;

    /** Base64url alphabet (RFC 4648 §5), no padding. */
    private const BASE64URL = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';

    /**
     * Generate a new secure id.
     *
     * Uses random_bytes() (CSPRNG) and base64url encoding without padding,
     * producing ~22 characters of URL-safe output.
     */
    public static function generate(): string
    {
        $bytes = random_bytes(self::BYTE_LENGTH);

        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * Entropy of an id produced by generate(), in bits.
     *
     * Exposed so tests and callers can assert the >=112-bit requirement
     * without re-implementing the math.
     */
    public static function entropyBits(): int
    {
        return self::BYTE_LENGTH * 8;
    }

    /**
     * True if the given string is a well-formed id from this generator.
     *
     * Validates the base64url alphabet and an entropy-equivalent length
     * (>= 19 base64url chars => >= 114 bits, satisfies the 112-bit floor).
     */
    public static function isValid(string $id): bool
    {
        if ($id === '' || strlen($id) > 64) {
            return false;
        }

        if (strlen($id) < 19) {
            return false;
        }

        return preg_match('/^['.preg_quote(self::BASE64URL, '/').']+$/', $id) === 1;
    }
}
