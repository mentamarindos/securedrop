<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-token API authentication (spec: public-api / design: Public API & Keys).
 *
 * Parses `Authorization: Bearer <key>`, resolves the ApiKey whose `key_hash`
 * matches the SHA-256 of the presented key, and attaches it to the request as
 * the `api_key` attribute. On success it stamps `last_used_at`. A missing or
 * malformed header, or an unrecognised key, aborts with 401. The matched key's
 * owner becomes the request's acting principal (so controllers can read
 * `auth()->id()` / the `api_key` attribute to set `owner_id`).
 */
class ApiKeyAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if ($token === null) {
            abort(401, 'Missing or malformed Authorization header.');
        }

        $apiKey = ApiKey::findByToken($token);

        if ($apiKey === null) {
            abort(401, 'Invalid API key.');
        }

        // Record usage so the owner can see recent activity in the dashboard.
        // saveQuietly avoids re-touching updated_at / firing observers.
        $apiKey->last_used_at = now();
        $apiKey->saveQuietly();

        // Attach the resolved key for downstream middleware/controllers.
        $request->attributes->set('api_key', $apiKey);

        // Resolve the key's owner as the request user for convenience.
        $request->setUserResolver(fn () => $apiKey->user);

        return $next($request);
    }

    /**
     * Pull the token out of `Authorization: Bearer <key>`.
     * Returns null when the header is absent, not a Bearer scheme, or empty.
     */
    private function extractToken(Request $request): ?string
    {
        $header = $request->header('Authorization', '');

        if (! str_starts_with($header, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($header, 7));

        return $token === '' ? null : $token;
    }
}
