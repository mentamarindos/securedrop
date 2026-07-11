<?php

namespace App\Http\Controllers;

use App\Models\Secret;
use App\Models\SecretFile;
use App\Models\SecretView;
use App\Notifications\SecretActivity;
use App\Services\AuditLog as Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Public secret retrieval + manual delete (spec: secret-management).
 *
 * The server is a dumb ciphertext vault: it stores only AES-256-GCM
 * ciphertext + iv and returns them to the browser, which decrypts locally
 * using the key in the URL fragment (#dataKey) — a fragment the HTTP layer
 * never transmits. The full URL (with fragment) is NEVER logged or stored.
 *
 * Lifecycle enforced here:
 *  - expired  -> 410 + audit 'expired'
 *  - views exhausted -> purge + audit 'deleted' + 410
 *  - password set -> gate: must POST /unlock with a one-way gate verifier
 *    before the payload is returned. On success /unlock returns ONLY the
 *    password-wrapped blob (wrapped_key + wrap_iv + salt) — NOT the plaintext
 *    and NOT the dataKey — so the CLIENT can re-derive the password key,
 *    unwrap the dataKey, and decrypt locally. The server never sees the
 *    password or the dataKey, so it cannot decrypt even though it gates.
 *  - burn_after_read -> delete after serving + audit 'deleted'.
 */
class SecretController extends Controller
{
    private function ipHash(Request $request): string
    {
        return hash('sha256', $request->ip().config('app.key'));
    }

    public function show(Request $request, Secret $secret): View|RedirectResponse
    {
        // (a) expired
        if ($secret->isExpired()) {
            Audit::record('expired', $secret, $request);
            abort(410, 'Secret expired.');
        }

        // (b) views exhausted -> purge
        if ($secret->viewsExhausted()) {
            $secret->delete();
            Audit::record('deleted', $secret, $request);
            abort(410, 'Secret no longer available.');
        }

        // (c) password gate: require proof before returning ciphertext.
        if ($secret->password_hash !== null && ! $request->session()->get('unlocked_secret_'.$secret->getKey())) {
            return view('secrets.unlock', ['secret' => $secret]);
        }

        // Allowed view: increment, record, audit.
        $secret->increment('current_views');
        SecretView::create([
            'secret_id' => $secret->getKey(),
            'viewed_at' => now(),
            'ip_hash' => $this->ipHash($request),
            'user_agent' => (string) $request->userAgent(),
        ]);
        Audit::record('viewed', $secret, $request);

        $burn = $secret->burn_after_read;

        // Capture payload for the client BEFORE any burn delete.
        // wrapped_key/wrap_iv/salt are the Layer-2 wrapping blob (null when the
        // secret has no password). The server NEVER holds the dataKey, so it
        // cannot decrypt; only the client can unwrap once it proves the password.
        $payload = [
            'encrypted_payload' => $secret->encrypted_payload,
            'iv' => $secret->iv,
            'wrapped_key' => $secret->wrapped_key,
            'wrap_iv' => $secret->wrap_iv,
            'salt' => $secret->salt,
        ];

        // Owner notification (Slice 7) — queued + non-blocking. Payload is ONLY
        // the non-secret title + event; no key material ever leaves the server.
        // Notify on a successful non-burn view, or on the burn-triggered delete.
        $owner = $secret->owner;
        $title = $secret->title;

        if ($burn) {
            // Delete only after we have the in-memory payload to render.
            $secret->delete();
            Audit::record('deleted', $secret, $request);
            $owner?->notify(new SecretActivity('deleted', $title));
        } else {
            $owner?->notify(new SecretActivity('viewed', $title));
        }

        // Slice 3: build signed, short-TTL download URLs for attached files. The
        // server only signs the path; it never sees the decryption key (fragment).
        $files = $secret->files->map(function (SecretFile $file) use ($secret) {
            return [
                'id' => $file->getKey(),
                'mime' => $file->mime,
                'size' => $file->size,
                'url' => URL::temporarySignedRoute(
                    'secrets.files.download',
                    now()->addSeconds((int) config('secretdrop.download_ttl', 60)),
                    ['secret' => $secret->getKey(), 'file' => $file->getKey()]
                ),
            ];
        })->all();

        return view('secrets.show', ['payload' => $payload, 'files' => $files]);
    }

    /**
     * Password gate + Layer-2 key handoff (Slice 5 — REAL two-layer crypto).
     *
     * The server NEVER sees the password or the dataKey. The client proves
     * password knowledge with a one-way gate verifier posted as `password_hash`
     * (SHA-256 of the PBKDF2-derived key). We compare it constant-time. On
     * success we return the password-wrapped blob (wrapped_key + wrap_iv + salt)
     * — NOT the plaintext and NOT the dataKey — so the CLIENT can re-derive the
     * password key, unwrap the dataKey, and decrypt the payload locally. The
     * server therefore cannot decrypt even though it gates access.
     *
     * Hardening: the verifier, the password, and the dataKey are never logged.
     */
    public function unlock(Request $request, Secret $secret): \Illuminate\Http\JsonResponse
    {
        // No password set: nothing to unlock.
        if ($secret->password_hash === null) {
            return response()->json(['message' => 'This secret has no password.'], 200);
        }

        // Slice 4: per-secret + hashed-IP password-attempt budget (5/min). We
        // gate manually (rather than via the `throttle:password-attempt`
        // middleware) so a locked-out response does not pre-empt the audit of a
        // genuine failed attempt below. The bucket key matches the named
        // 'password-attempt' limiter defined in AppServiceProvider.
        $attemptKey = 'password-attempt:'.$secret->getKey().':'.$this->ipHash($request);
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return response()->json([
                'message' => 'Too many password attempts. Please wait '
                    .RateLimiter::availableIn($attemptKey).' seconds.',
            ], 429);
        }

        $request->validate(['password_hash' => ['required', 'string']]);

        // Constant-time compare of the client-supplied gate verifier. The raw
        // password is never transmitted; only this one-way verifier is. We never
        // log it (AuditLog records ip_hash + ua only).
        if (! hash_equals((string) $secret->password_hash, (string) $request->password_hash)) {
            RateLimiter::hit($attemptKey, 60);
            Audit::record('failed_password', $secret, $request);
            return response()->json(['message' => 'Incorrect password.'], 401);
        }

        RateLimiter::clear($attemptKey);
        $request->session()->put('unlocked_secret_'.$secret->getKey(), true);

        // Hand back ONLY the wrapping blob; the client unwraps locally. The
        // dataKey is never sent. The password is never sent.
        return response()->json([
            'wrapped_key' => $secret->wrapped_key,
            'wrap_iv' => $secret->wrap_iv,
            'salt' => $secret->salt,
        ], 200);
    }

    /**
     * Manual delete (owner only). Purges the row and audits 'deleted'.
     */
    public function destroy(Request $request, Secret $secret): RedirectResponse
    {
        if ($request->user()?->getAuthIdentifier() !== $secret->owner_id) {
            abort(403, 'You do not own this secret.');
        }

        $title = $secret->title;
        $owner = $secret->owner;
        $secret->delete();
        Audit::record('deleted', $secret, $request, $request->user()?->getAuthIdentifier());
        // Owner notification (Slice 7) — queued + non-blocking; title only.
        $owner?->notify(new SecretActivity('deleted', $title));

        return redirect()->to('/')->with('status', 'Secret deleted.');
    }
}
