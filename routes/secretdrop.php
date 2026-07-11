<?php

use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\SecretController;
use App\Livewire\ApiKeys;
use App\Livewire\CreateSecret;
use Illuminate\Support\Facades\Route;

/*
 * SecretDrop core routes (Slice 2). Loaded from bootstrap/app.php via:
 *
 *     ->withRouting(
 *         web: base_path('routes/web.php'),
 *         then: fn () => require base_path('routes/secretdrop.php'),
 *     )
 *
 * IMPORTANT: routes loaded through `then:` are NOT automatically wrapped in the
 * web middleware group. We wrap them explicitly so session/auth cookies work.
 * (Documented in SETUP.md Slice 2 section.)
 */

Route::middleware('web')->group(function () {
    // Create — requires an authenticated, verified user. Throttled via the named
    // `create` limiter (20/min/IP, defined in AppServiceProvider — Slice 4).
    Route::get('/secrets/create', CreateSecret::class)
        ->middleware(['auth', 'verified', 'throttle:create']);

    // Dashboard (authenticated) — Slice 4.
    Route::get('/dashboard', \App\Livewire\Dashboard::class)
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    // API key management (authenticated, verified) — Slice 6.
    Route::get('/settings/api-keys', ApiKeys::class)
        ->middleware(['auth', 'verified']);

    // Public retrieval + password gate + manual delete. Throttled via the named
    // `view` limiter (60/min/IP, defined in AppServiceProvider — Slice 4). The
    // password-attempt budget is enforced manually inside SecretController@unlock.
    Route::middleware('throttle:view')->group(function () {
        Route::get('/s/{secret}', [SecretController::class, 'show'])->name('secrets.show');
        Route::post('/s/{secret}/unlock', [SecretController::class, 'unlock'])->name('secrets.unlock');
        Route::post('/s/{secret}/delete', [SecretController::class, 'destroy'])->name('secrets.destroy');
    });

    // ---------------------------------------------------------------------------
    // Slice 3 — resumable chunked file upload (authenticated, verified).
    // The server stores ONLY ciphertext chunks + the final encrypted blobs.
    // ---------------------------------------------------------------------------
    Route::middleware(['auth', 'verified', 'throttle:20,1'])->group(function () {
        Route::post('/secrets/uploads/sessions', [FileUploadController::class, 'createSession'])
            ->name('uploads.sessions.create');
        Route::put('/secrets/uploads/sessions/{token}/chunks/{index}', [FileUploadController::class, 'uploadChunk'])
            ->name('uploads.chunks.put');
        Route::get('/secrets/uploads/sessions/{token}/status', [FileUploadController::class, 'status'])
            ->name('uploads.status');
        Route::post('/secrets/uploads/sessions/{token}/finalize', [FileUploadController::class, 'finalize'])
            ->name('uploads.finalize');
    });

    // Signed file download (Slice 3). Short-TTL temporary signed route; the server
    // streams ciphertext verbatim (never decrypts). Throttled per Slice 3 budget.
    Route::get('/s/{secret}/files/{file}', [FileDownloadController::class, 'download'])
        ->name('secrets.files.download')
        ->middleware(['signed', 'throttle:30,1']);
});
