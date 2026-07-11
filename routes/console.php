<?php

use App\Jobs\DeleteExpiredSecrets;
use App\Jobs\DeleteOrphanUploads;
use Illuminate\Support\Facades\Schedule;

/*
 * SecretDrop scheduler (Slice 7).
 *
 * Loaded automatically by Laravel 11 from routes/console.php (the default
 * withRouting() already points console routes here). Do NOT also register a
 * Console Kernel — Laravel 11 uses this file instead.
 *
 * Run in dev with: php artisan schedule:run   (or `php artisan schedule:work`)
 * In production (Laravel Cloud) the platform runs the scheduler for you; the
 * definitions below are environment-agnostic.
 *
 * The purge jobs run synchronously (they do not implement ShouldQueue) so they
 * execute reliably even when no queue worker is running. The owner
 * notification they dispatch is itself queued (App\Notifications\SecretActivity).
 */
Schedule::job(new DeleteExpiredSecrets)->everyMinute();
Schedule::job(new DeleteOrphanUploads)->everyFifteenMinutes();
