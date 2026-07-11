<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security hardening headers (Slice 5 — optional but recommended for prod).
 *
 * These headers defend the zero-knowledge vault at the transport/presentation
 * layer: never sniff the content type, deny framing (clickjacking), strip the
 * referrer, and enforce HTTPS via HSTS in production. They never touch the
 * secret payload, the fragment, the password, or the dataKey.
 *
 * Registration (once a PHP toolchain is available) — add to the web middleware
 * group in bootstrap/app.php, e.g.:
 *
 *     ->withMiddleware(function (Middleware $middleware) {
 *         $middleware->append(\App\Http\Middleware\SecureHeaders::class);
 *     })
 *
 * (Documented in SETUP.md Slice 5 rather than edited here so the delta stays a
 * single, reviewable file.)
 */
final class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        // HSTS only makes sense over real TLS (production).
        if (app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}
