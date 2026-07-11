<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce a required API scope on a route (spec: public-api).
 *
 * Registered as the `api.scope` alias and used as `api.scope:secrets:create`.
 * It reads the ApiKey attached by ApiKeyAuth (request attribute `api_key`) and
 * aborts 403 when the key lacks the requested scope. The scope is supplied as
 * the first middleware parameter. ApiKeyAuth MUST run first in the stack.
 */
class CheckApiScope
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        /** @var ApiKey|null $apiKey */
        $apiKey = $request->attributes->get('api_key');

        if ($apiKey === null) {
            // ApiKeyAuth must run before this middleware.
            abort(401, 'API key authentication required.');
        }

        if (! $apiKey->hasScope($scope)) {
            abort(403, "API key is missing the required scope: {$scope}.");
        }

        return $next($request);
    }
}
