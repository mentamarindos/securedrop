<?php

use App\Http\Controllers\Api\SecretApiController;
use Illuminate\Support\Facades\Route;

/*
 * SecretDrop public REST API (Slice 6 — Public API + scoped API keys).
 *
 * Loaded from bootstrap/app.php via the `then:` routing hook, alongside
 * routes/secretdrop.php. Example (see SETUP.md Slice 6):
 *
 *     ->withRouting(
 *         web: base_path('routes/web.php'),
 *         then: function () {
 *             require base_path('routes/secretdrop.php');
 *             require base_path('routes/secretdrop-api.php');
 *         },
 *     )
 *
 * The `api.key` and `api.scope` middleware aliases are registered in
 * bootstrap/app.php (SETUP.md Slice 6). The whole group is throttled by the
 * named `api` limiter (defined in AppServiceProvider, Slice 4).
 */

Route::prefix('api')
    ->middleware(['throttle:api'])
    ->group(function () {
        Route::post('/secrets', [SecretApiController::class, 'store'])
            ->middleware(['api.key', 'api.scope:secrets:create']);

        Route::get('/secrets/{secret}', [SecretApiController::class, 'show'])
            ->middleware(['api.key', 'api.scope:secrets:read']);

        Route::delete('/secrets/{secret}', [SecretApiController::class, 'destroy'])
            ->middleware(['api.key', 'api.scope:secrets:delete']);
    });
