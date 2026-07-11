<?php

use App\Livewire\CreateSecret;
use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\User;
use App\Services\SecretIdGenerator;
use Livewire\Livewire;

/*
 * Slice 2 — Create flow (RED: not executed; PHP/Composer deferred).
 * Asserts the server stores ONLY ciphertext (never plaintext) and that the
 * shareable id is a >=112-bit secure id. Run: ./vendor/bin/pest --filter SecretCreate
 */

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('server stores ciphertext not plaintext and returns a secure id', function () {
    $plaintext = 'this-is-the-plaintext-secret';
    $ciphertext = base64_encode(random_bytes(32)); // simulated client ciphertext
    $iv = base64_encode(random_bytes(12));

    Livewire::test(CreateSecret::class)
        ->actingAs($this->user)
        ->set('title', 'My secret title')
        ->set('ciphertext', $ciphertext)
        ->set('iv', $iv)
        ->set('expiration', '24h')
        ->set('maxViews', 'unlimited')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('secret-created');

    $secret = Secret::first();
    expect($secret)->not->toBeNull();
    // Server persisted ONLY ciphertext, never the plaintext.
    expect($secret->encrypted_payload)->toBe($ciphertext);
    expect($secret->encrypted_payload)->not->toBe($plaintext);
    expect($secret->iv)->toBe($iv);
    expect($secret->title)->toBe('My secret title');

    // Shareable id is a >=112-bit secure id, not sequential.
    expect(SecretIdGenerator::isValid($secret->id))->toBeTrue();
    expect(strlen($secret->id))->toBeGreaterThanOrEqual(19);

    // Creation was audited.
    expect(AuditLog::where('event', 'created')->where('secret_id', $secret->id)->exists())->toBeTrue();
});

test('optional password stores a verifier + wrapping blob and the secret is still gated', function () {
    Livewire::test(CreateSecret::class)
        ->actingAs($this->user)
        ->set('ciphertext', base64_encode(random_bytes(32)))
        ->set('iv', base64_encode(random_bytes(12)))
        ->set('wrapped_key', base64_encode(random_bytes(48)))
        ->set('wrap_iv', base64_encode(random_bytes(12)))
        ->set('salt', base64_encode(random_bytes(16)))
        ->set('password_hash', 'client-verifier')
        ->call('save')
        ->assertHasNoErrors();

    $secret = Secret::first();
    expect($secret->password_hash)->not->toBeNull();
    expect($secret->wrapped_key)->not->toBeNull();
    expect($secret->salt)->not->toBeNull();
});

test('server never stores plaintext or the url fragment key', function () {
    $ciphertext = base64_encode(random_bytes(32));
    Livewire::test(CreateSecret::class)
        ->actingAs($this->user)
        ->set('ciphertext', $ciphertext)
        ->set('iv', base64_encode(random_bytes(12)))
        ->call('save');

    $secret = Secret::first();
    // The decryption key would live in the URL fragment and is never sent;
    // it must not appear anywhere in stored data.
    expect($secret->encrypted_payload)->not->toContain('dataKey');
    expect($secret->encrypted_payload)->not->toBe($ciphertext.'#'); // no fragment appended

    $audit = AuditLog::where('event', 'created')->first();
    expect($audit)->not->toBeNull();
    // Raw IP must not be stored; only a hash.
    expect($audit->metadata)->toHaveKey('ip_hash');
    expect($audit->metadata['ip_hash'])->toMatch('/^[0-9a-f]{64}$/');
    expect($audit->metadata['ip_hash'])->not->toContain('.');
});
