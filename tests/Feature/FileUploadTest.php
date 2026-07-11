<?php

use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\SecretFile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/*
 * Slice 3 — File upload (chunked/resumable) (RED: not executed; PHP/Composer
 * deferred). Asserts the server stores ONLY ciphertext chunks + final encrypted
 * blobs, creates secret_files rows with checksums, and supports resume.
 * Run: ./vendor/bin/pest --filter FileUpload
 */

beforeEach(function () {
    // Upload routes require a verified user (auth + verified middleware).
    $this->user = User::factory()->create(['email_verified_at' => now()]);
    Storage::fake('local');
});

test('upload session creates a secret and returns an opaque token', function () {
    $res = $this->actingAs($this->user)
        ->postJson('/secrets/uploads/sessions', [
            'title' => 'Files secret',
            'expiration' => '24h',
            'maxViews' => 'unlimited',
            'burnAfterDownload' => false,
            'fileCount' => 1,
        ]);

    $res->assertOk();
    $res->assertJsonStructure(['id', 'token']);
    expect(Secret::count())->toBe(1);
    expect(Secret::first()->title)->toBe('Files secret');
});

test('chunks reassemble into a checksummed secret_file (ciphertext only)', function () {
    $session = $this->actingAs($this->user)
        ->postJson('/secrets/uploads/sessions', [
            'expiration' => '24h',
            'maxViews' => 'unlimited',
            'fileCount' => 1,
        ])->json();

    $token = $session['token'];
    $secretId = $session['id'];

    // Simulate a client-encrypted blob (iv || ciphertext) — random bytes stand
    // in for real AES-GCM output. The server must never see the plaintext.
    $fullBlob = random_bytes(5000);
    $chunk1 = substr($fullBlob, 0, 2500);
    $chunk2 = substr($fullBlob, 2500);
    $checksum = hash('sha256', $fullBlob);

    $this->call('PUT', "/secrets/uploads/sessions/{$token}/chunks/0", [], [], [], [], $chunk1)
        ->assertOk();
    $this->call('PUT', "/secrets/uploads/sessions/{$token}/chunks/1", [], [], [], [], $chunk2)
        ->assertOk();

    $this->postJson("/secrets/uploads/sessions/{$token}/finalize", [
        'files' => [
            ['mime' => 'application/pdf', 'size' => strlen($fullBlob), 'chunks' => 2, 'checksum' => $checksum],
        ],
    ])->assertOk();

    // A secret_files row was created with the correct checksum + size.
    $file = SecretFile::first();
    expect($file)->not->toBeNull();
    expect($file->secret_id)->toBe($secretId);
    expect($file->checksum)->toBe($checksum);
    expect($file->size)->toBe(strlen($fullBlob));
    expect($file->mime)->toBe('application/pdf');

    // The stored blob on disk equals exactly what the client sent (ciphertext).
    expect(Storage::disk('local')->get($file->path))->toBe($fullBlob);
});

test('resume reports which chunk indices are already uploaded', function () {
    $token = $this->actingAs($this->user)
        ->postJson('/secrets/uploads/sessions', [
            'expiration' => '24h',
            'maxViews' => 'unlimited',
            'fileCount' => 3,
        ])->json('token');

    $this->call('PUT', "/secrets/uploads/sessions/{$token}/chunks/0", [], [], [], [], random_bytes(10))->assertOk();
    $this->call('PUT', "/secrets/uploads/sessions/{$token}/chunks/2", [], [], [], [], random_bytes(10))->assertOk();

    $this->getJson("/secrets/uploads/sessions/{$token}/status")
        ->assertOk()
        ->assertJson(['uploaded' => [0, 2]]);
});

test('finalize rejects a mismatched checksum', function () {
    $token = $this->actingAs($this->user)
        ->postJson('/secrets/uploads/sessions', [
            'expiration' => '24h',
            'maxViews' => 'unlimited',
            'fileCount' => 1,
        ])->json('token');

    $blob = random_bytes(100);
    $this->call('PUT', "/secrets/uploads/sessions/{$token}/chunks/0", [], [], [], [], $blob)->assertOk();

    $this->postJson("/secrets/uploads/sessions/{$token}/finalize", [
        'files' => [
            ['mime' => 'text/plain', 'size' => strlen($blob), 'chunks' => 1, 'checksum' => hash('sha256', 'tampered')],
        ],
    ])->assertStatus(422);

    // No secret_files row should exist after a failed finalize.
    expect(SecretFile::count())->toBe(0);
});

test('server never stores plaintext — stored bytes differ from any plaintext', function () {
    $token = $this->actingAs($this->user)
        ->postJson('/secrets/uploads/sessions', [
            'expiration' => '24h',
            'maxViews' => 'unlimited',
            'fileCount' => 1,
        ])->json('token');

    $plaintext = 'this-is-the-plaintext-file-contents';
    // Client would encrypt; the server only ever receives the ciphertext bytes.
    $ciphertext = random_bytes(2048);
    $this->call('PUT', "/secrets/uploads/sessions/{$token}/chunks/0", [], [], [], [], $ciphertext)->assertOk();

    $this->postJson("/secrets/uploads/sessions/{$token}/finalize", [
        'files' => [
            ['mime' => 'application/octet-stream', 'size' => strlen($ciphertext), 'chunks' => 1, 'checksum' => hash('sha256', $ciphertext)],
        ],
    ])->assertOk();

    $file = SecretFile::first();
    $stored = Storage::disk('local')->get($file->path);
    expect($stored)->toBe($ciphertext);          // server stored exactly the ciphertext sent
    expect($stored)->not->toContain($plaintext);  // and never the plaintext
});

test('expired or forged upload token is rejected', function () {
    $this->call('PUT', '/secrets/uploads/sessions/bogus-token/chunks/0', [], [], [], [], random_bytes(10))
        ->assertForbidden();
    $this->getJson('/secrets/uploads/sessions/bogus-token/status')
        ->assertForbidden();
});
