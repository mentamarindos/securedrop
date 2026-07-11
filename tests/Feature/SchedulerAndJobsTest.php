<?php

use App\Jobs\DeleteExpiredSecrets;
use App\Jobs\DeleteOrphanUploads;
use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\SecretFile;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

/*
 * Slice 7 — Scheduler + background jobs (RED: not executed; PHP/Composer
 * deferred per environment constraint).
 *
 * Model under test:
 *   - App\Jobs\DeleteExpiredSecrets  (routes/console.php -> everyMinute)
 *   - App\Jobs\DeleteOrphanUploads   (routes/console.php -> everyFifteenMinutes)
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter SchedulerAndJobs
 */

test('expired secrets are purged, files removed, and audited as expired', function () {
    Storage::fake('local');
    Config::set(['secretdrop.file_disk' => 'local', 'secretdrop.upload_disk' => 'local']);

    $secret = Secret::factory()->expired()->create();
    $path = 'secrets/'.$secret->getKey().'/blob.enc';
    Storage::disk('local')->put($path, 'aes-gcm-ciphertext-bytes');
    SecretFile::factory()->create(['secret_id' => $secret->getKey(), 'path' => $path]);

    expect(Storage::disk('local')->exists($path))->toBeTrue();

    (new DeleteExpiredSecrets)->handle();

    // Secret + its file row are gone.
    expect(Secret::where('id', $secret->getKey())->exists())->toBeFalse();
    expect(SecretFile::where('secret_id', $secret->getKey())->exists())->toBeFalse();
    // Backing ciphertext blob removed from storage.
    expect(Storage::disk('local')->exists($path))->toBeFalse();
    // Append-only ledger records the system purge.
    expect(AuditLog::where('event', 'expired')
        ->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('expiry purge is idempotent and safe to re-run', function () {
    Storage::fake('local');
    Config::set(['secretdrop.file_disk' => 'local']);

    $secret = Secret::factory()->expired()->create();

    (new DeleteExpiredSecrets)->handle();
    expect(Secret::where('id', $secret->getKey())->exists())->toBeFalse();

    // A second pass over an already-empty table must not error.
    expect(fn () => (new DeleteExpiredSecrets)->handle())->not->toThrow(\Throwable::class);
    expect(Secret::where('id', $secret->getKey())->exists())->toBeFalse();
});

test('orphan upload chunks and dangling secret_files rows are cleaned', function () {
    // Use a REAL temp disk so we can set old mtimes (in-memory fake has no mtime).
    $tmp = storage_path('framework/testing/orphans');
    $diskName = 'orphan-test';
    Config::set([
        'filesystems.disks.'.$diskName => ['driver' => 'local', 'root' => $tmp],
        'secretdrop.upload_disk' => $diskName,
        'secretdrop.file_disk' => $diskName,
    ]);

    $disk = Storage::disk($diskName);
    $ttl = (int) config('secretdrop.upload_ttl', 3600);

    // Stale chunk, older than the upload TTL -> removed.
    $stale = 'uploads/session1/0.part';
    $disk->put($stale, 'chunk-a');
    touch($disk->path($stale), time() - ($ttl + 60));

    // Fresh chunk -> kept.
    $fresh = 'uploads/session2/0.part';
    $disk->put($fresh, 'chunk-b');

    // Dangling secret_files row: its backing file is missing on disk -> removed.
    $ownerSecret = Secret::factory()->create();
    $orphan = SecretFile::factory()->for($ownerSecret)
        ->create(['path' => 'secrets/ghost/missing.enc']);

    (new DeleteOrphanUploads)->handle();

    expect($disk->exists($stale))->toBeFalse();
    expect($disk->exists($fresh))->toBeTrue();
    expect(SecretFile::where('id', $orphan->getKey())->exists())->toBeFalse();

    $disk->deleteDirectory('uploads');
});
