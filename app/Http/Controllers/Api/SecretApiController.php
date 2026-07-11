<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Secret;
use App\Notifications\SecretActivity;
use App\Services\AuditLog as Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public REST API for secrets (spec: public-api / design: Public API & Keys).
 *
 * Zero-knowledge invariant: the server stores ONLY ciphertext + iv (+ optional
 * Layer-2 wrapping blob + gate verifier). These endpoints therefore NEVER
 * accept or return the decryption key, and the metadata GET endpoint NEVER
 * returns the encrypted payload or wrapped key — those are retrievable only
 * through the web view flow that needs the URL fragment key.
 *
 * Auth + scope are enforced upstream by the `api.key` and `api.scope` middleware
 * (see routes/secretdrop-api.php). The acting owner is the authenticated API
 * key's user.
 */
class SecretApiController extends Controller
{
    /**
     * POST /api/secrets — requires `secrets:create`.
     *
     * Body mirrors the web create contract (already client-encrypted):
     *   encrypted_payload, iv
     *   optional: wrapped_key, wrap_iv, salt, password_hash
     *   title (optional), expires_at (optional ISO-8601), max_views (optional int)
     *   burn_after_read (bool), burn_after_download (bool)
     *
     * The owner is the authenticated API key's user. Returns `{ id }`; the
     * client builds the share URL `/s/{id}#key`.
     */
    public function store(Request $request): JsonResponse
    {
        /** @var \App\Models\ApiKey $apiKey */
        $apiKey = $request->attributes->get('api_key');

        $data = $request->validate([
            'encrypted_payload' => ['required', 'string'],
            'iv' => ['required', 'string'],
            'wrapped_key' => ['nullable', 'string'],
            'wrap_iv' => ['nullable', 'string'],
            'salt' => ['nullable', 'string'],
            'password_hash' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date'],
            'max_views' => ['nullable', 'integer', 'min:1'],
            'burn_after_read' => ['boolean'],
            'burn_after_download' => ['boolean'],
        ]);

        // Layer-2 fields are a group: present together or all absent (matches
        // the web CreateSecret contract). When present, the server stores the
        // real wrapping material + gate verifier; when absent, the secret is
        // pure Layer-1 and the Layer-2 columns stay null.
        $isPasswordProtected = ! empty($data['wrapped_key']);

        $secret = Secret::create([
            'owner_id' => $apiKey->user_id,
            'title' => $data['title'] ?? null,
            'encrypted_payload' => $data['encrypted_payload'],
            'iv' => $data['iv'],
            'expires_at' => $data['expires_at'] ?? null,
            'max_views' => $data['max_views'] ?? null,
            'current_views' => 0,
            'password_hash' => $isPasswordProtected ? ($data['password_hash'] ?? null) : null,
            'wrapped_key' => $isPasswordProtected ? $data['wrapped_key'] : null,
            'wrap_iv' => $isPasswordProtected ? $data['wrap_iv'] : null,
            'salt' => $isPasswordProtected ? $data['salt'] : null,
            'burn_after_read' => (bool) ($data['burn_after_read'] ?? false),
            'burn_after_download' => (bool) ($data['burn_after_download'] ?? false),
        ]);

        Audit::record('created', $secret, $request, $apiKey->user_id);

        return response()->json(['id' => $secret->getKey()], 201);
    }

    /**
     * GET /api/secrets/{id} — requires `secrets:read`.
     *
     * Returns METADATA ONLY — never the encrypted payload, the iv, or the
     * wrapped key (those need the URL fragment key held by the recipient).
     * 404 if missing or not owned, 410 if expired.
     */
    public function show(Request $request, Secret $secret): JsonResponse
    {
        /** @var \App\Models\ApiKey $apiKey */
        $apiKey = $request->attributes->get('api_key');

        // Hide secrets owned by other keys (avoid existence enumeration).
        if ($secret->owner_id !== $apiKey->user_id) {
            abort(404, 'Secret not found.');
        }

        if ($secret->isExpired()) {
            Audit::record('expired', $secret, $request, $apiKey->user_id);
            abort(410, 'Secret expired.');
        }

        return response()->json([
            'id' => $secret->getKey(),
            'title' => $secret->title,
            'type' => $secret->files()->exists() ? 'file' : 'text',
            'created_at' => $secret->created_at?->toIso8601String(),
            'expires_at' => $secret->expires_at?->toIso8601String(),
            'max_views' => $secret->max_views,
            'current_views' => $secret->current_views,
            'status' => $this->statusFor($secret),
        ]);
    }

    /**
     * DELETE /api/secrets/{id} — requires `secrets:delete`.
     *
     * Purges the secret + audits `deleted`. 404 if missing or not owned.
     */
    public function destroy(Request $request, Secret $secret): JsonResponse
    {
        /** @var \App\Models\ApiKey $apiKey */
        $apiKey = $request->attributes->get('api_key');

        if ($secret->owner_id !== $apiKey->user_id) {
            abort(404, 'Secret not found.');
        }

        $title = $secret->title;
        $owner = $secret->owner;
        $secret->delete();
        Audit::record('deleted', $secret, $request, $apiKey->user_id);
        // Owner notification (Slice 7) — queued + non-blocking; title only.
        $owner?->notify(new SecretActivity('deleted', $title));

        return response()->json(['deleted' => true], 200);
    }

    private function statusFor(Secret $secret): string
    {
        if ($secret->isExpired()) {
            return 'expired';
        }

        if ($secret->current_views > 0) {
            return 'viewed';
        }

        return 'active';
    }
}
