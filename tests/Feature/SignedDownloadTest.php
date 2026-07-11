<?php

use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\SecretFile;
use App\Models\SecretView;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/*
 * Slice 3 — Signed file download (RED: not executed; PHP/Composer deferred).
 * Asserts the signed route streams ciphertext verbatim, rejects unsigned/
 * tampered requests with 403, and honours burn_after_download (purge + audit).
 * Run: ./vendor/bin/pest --filter SignedDownload
 */

beforeEach(function () {
    $this->user = User::factory()->create(['email_verified_at' => now()]);
    Storage::fake('local');
});

test('valid signed url streams the encrypted blob (never decrypts)', function () {
    $secret = Secret::factory()->create(['owner_id' => $this->user->id]);
    $blob = random_bytes(1024); // simulated client ciphertext blob
    $path = "secrets/{$secret->id}/abc123.enc";
    Storage::disk('local')->put($path, $blob);

    $file = SecretFile::create([
        'secret_id' => $secret->id,
        'path' => $path,
        'size' => strlen($blob),
        'mime' => 'application/pdf',
        'checksum' => hash('sha256', $blob),
    ]);

    $url = URL::temporarySignedRoute(
        'secrets.files.download',
        now()->addSeconds(60),
        ['secret' => $secret->id, 'file' => $file->id]
    );

    $response = $this->get($url);
    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/octet-stream');
    expect($response->streamedContent())->toBe($blob);

    // Download was tracked + audited.
    expect(SecretView::where('secret_id', $secret->id)->exists())->toBeTrue();
    expect(AuditLog::where('event', 'downloaded')->where('secret_id', $secret->id)->exists())->toBeTrue();
});

test('missing signature is rejected with 403', function () {
    $secret = Secret::factory()->create(['owner_id' => $this->user->id]);
    $file = SecretFile::create([
        'secret_id' => $secret->id,
        'path' => "secrets/{$secret->id}/x.enc",
        'size' => 8,
        'mime' => 'application/octet-stream',
        'checksum' => 'deadbeef',
    ]);

    $this->get("/s/{$secret->id}/files/{$file->id}")->assertForbidden();
});

test('tampered signature is rejected with 403', function () {
    $secret = Secret::factory()->create(['owner_id' => $this->user->id]);
    $file = SecretFile::create([
        'secret_id' => $secret->id,
        'path' => "secrets/{$secret->id}/x.enc",
        'size' => 8,
        'mime' => 'application/octet-stream',
        'checksum' => 'deadbeef',
    ]);

    $url = URL::temporarySignedRoute(
        'secrets.files.download',
        now()->addSeconds(60),
        ['secret' => $secret->id, 'file' => $file->id]
    );
    // Flip a character in the signature query param.
    $tampered = preg_replace('/signature=[^&]+/', 'signature=zzzzzzzzzzzzzzzz', $url);

    $this->get($tampered)->assertForbidden();
});

test('expired signed url is rejected', function () {
    $secret = Secret::factory()->create(['owner_id' => $this->user->id]);
    $file = SecretFile::create([
        'secret_id' => $secret->id,
        'path' => "secrets/{$secret->id}/x.enc",
        'size' => 8,
        'mime' => 'application/octet-stream',
        'checksum' => 'deadbeef',
    ]);

    $url = URL::temporarySignedRoute(
        'secrets.files.download',
        now()->subSeconds(10), // already expired
        ['secret' => $secret->id, 'file' => $file->id]
    );

    $this->get($url)->assertForbidden();
});

test('burn_after_download deletes the file and audits deletion', function () {
    $secret = Secret::factory()->create([
        'owner_id' => $this->user->id,
        'burn_after_download' => true,
    ]);
    $blob = random_bytes(512);
    $path = "secrets/{$secret->id}/burn.enc";
    Storage::disk('local')->put($path, $blob);

    $file = SecretFile::create([
        'secret_id' => $secret->id,
        'path' => $path,
        'size' => strlen($blob),
        'mime' => 'application/octet-stream',
        'checksum' => hash('sha256', $blob),
    ]);

    $url = URL::temporarySignedRoute(
        'secrets.files.download',
        now()->addSeconds(60),
        ['secret' => $secret->id, 'file' => $file->id]
    );

    $response = $this->get($url);
    $response->assertOk();
    expect($response->streamedContent())->toBe($blob);

    // The only file was downloaded with burn_after_download -> file + secret purged.
    expect(SecretFile::find($file->id))->toBeNull();
    expect(Secret::find($secret->id))->toBeNull();
    expect(Storage::disk('local')->exists($path))->toBeFalse();
    expect(AuditLog::where('event', 'downloaded')->where('secret_id', $secret->id)->exists())->toBeTrue();
    expect(AuditLog::where('event', 'deleted')->where('secret_id', $secret->id)
        ->where('metadata->reason', 'burn_after_download')->exists())->toBeTrue();
});

test('a foreign file id is not served', function () {
    $secret = Secret::factory()->create(['owner_id' => $this->user->id]);
    $other = Secret::factory()->create(['owner_id' => $this->user->id]);
    $file = SecretFile::create([
        'secret_id' => $other->id,
        'path' => "secrets/{$other->id}/y.enc",
        'size' => 8,
        'mime' => 'application/octet-stream',
        'checksum' => 'deadbeef',
    ]);

    $url = URL::temporarySignedRoute(
        'secrets.files.download',
        now()->addSeconds(60),
        ['secret' => $secret->id, 'file' => $file->id] // mismatched ownership
    );

    $this->get($url)->assertNotFound();
});
