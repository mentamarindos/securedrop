<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Application service provider (Slice 4).
 *
 * Registers the NAMED rate limiters used across the SecretDrop routes:
 *   - create          20 / minute / IP   (create-secret form + upload session)
 *   - view            60 / minute / IP   (public /s/{id} retrieval + unlock)
 *   - password-attempt 5 / minute, keyed by secret + hashed IP (manual gate in
 *                         SecretController@unlock so we can also audit failures)
 *   - api             60 / minute / IP   (public REST API — Slice 6)
 *
 * Budgets are documented in SETUP.md (Slice 4) and are intentionally tunable;
 * they are deliberately conservative per-IP limits for a self-destructing
 * secret service. Adjust in one place here.
 *
 * INTEGRATION NOTE: this file is part of the SDD delta set. If your skeleton
 * (composer create-project) already generated app/Providers/AppServiceProvider.php,
 * MERGE this boot() rate-limiter block into the existing provider rather than
 * overwriting it — the rest of the provider can stay at the Laravel default.
 * bootstrap/providers.php already auto-registers App\Providers\AppServiceProvider.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('create', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('view', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // 5 attempts per minute, keyed by secret id + SHA-256(IP + app.key).
        // The key string here matches the bucket used by the manual gate in
        // SecretController@unlock so the two stay consistent if the
        // `throttle:password-attempt` middleware is ever applied as well.
        RateLimiter::for('password-attempt', function (Request $request) {
            $secretId = $request->route('secret')?->getKey() ?? 'unknown';
            $ipHash = hash('sha256', $request->ip().config('app.key'));

            return Limit::perMinute(5)->by('password-attempt:'.$secretId.':'.$ipHash);
        });

        // Public API limiter (Slice 6) — placeholder budget.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
