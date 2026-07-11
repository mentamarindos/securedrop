<?php

use App\Livewire\CreateSecret;
use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\User;
use Livewire\Livewire;

/*
 * Slice 5 — Password two-layer crypto (Layer-2) + hardening (RED: not executed;
 * PHP/Composer deferred per environment constraint).
 *
 * Model under test: the REAL two-layer crypto model. The browser does all
 * crypto (see resources/js/secretdrop/crypto.js). On create it sends the
 * Layer-1 ciphertext+iv PLUS, when a password is set, the Layer-2 wrapping
 * blob (wrapped_key, wrap_iv, salt) and a one-way gate verifier (password_hash).
 * The server NEVER receives the plaintext, the password, or the dataKey.
 *
 * unlock() verifies the gate verifier constant-time and, on success, returns
 * ONLY the wrapping blob so the CLIENT unwraps the dataKey. Wrong verifier -> 401;
 * brute force past the Slice-4 limiter -> 429.
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter PasswordCrypto
 */

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('with-password create stores wrapped key + salt + verifier, never plaintext dataKey/password', function () {
    Livewire::test(CreateSecret::class)
        ->actingAs($this->user)
        ->set('title', 'L2 secret')
        ->set('ciphertext', base64_encode(random_bytes(32)))
        ->set('iv', base64_encode(random_bytes(12)))
        ->set('wrapped_key', base64_encode(random_bytes(48)))
        ->set('wrap_iv', base64_encode(random_bytes(12)))
        ->set('salt', base64_encode(random_bytes(16)))
        ->set('password_hash', 'client-computed-gate-verifier')
        ->call('save')
        ->assertHasNoErrors();

    $secret = Secret::first();
    expect($secret)->not->toBeNull();

    // Real Layer-2 material is persisted.
    expect($secret->wrapped_key)->not->toBeNull();
    expect($secret->salt)->not->toBeNull();
    expect($secret->password_hash)->toBe('client-computed-gate-verifier');

    // The stored verifier is NOT the raw password (one-way; never persists pw).
    expect($secret->password_hash)->not->toBe('raw-password-never-sent');
});

test('correct verifier unlocks and returns the wrapped key blob', function () {
    $secret = Secret::factory()->create([
        'encrypted_payload' => base64_encode(random_bytes(32)),
        'iv' => base64_encode(random_bytes(12)),
        'wrapped_key' => base64_encode(random_bytes(48)),
        'wrap_iv' => base64_encode(random_bytes(12)),
        'salt' => base64_encode(random_bytes(16)),
        'password_hash' => 'correct-verifier',
    ]);

    $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'correct-verifier'])
        ->assertStatus(200)
        // Client uses these to derive key2, unwrap dataKey, and decrypt. The
        // server returns the blob but NEVER the plaintext or the dataKey.
        ->assertJson([
            'wrapped_key' => $secret->wrapped_key,
            'wrap_iv' => $secret->wrap_iv,
            'salt' => $secret->salt,
        ]);
});

test('wrong verifier returns 401 and audits failed_password', function () {
    $secret = Secret::factory()->create([
        'password_hash' => 'correct-verifier',
    ]);

    $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'wrong'])
        ->assertStatus(401);

    expect(AuditLog::where('event', 'failed_password')
        ->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('brute force exhausts the password limiter and returns 429', function () {
    $secret = Secret::factory()->create([
        'password_hash' => 'correct-verifier',
    ]);

    // The Slice-4 'password-attempt' budget is 5/min; attempts 1-5 are 401.
    for ($i = 0; $i < 5; $i++) {
        $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'wrong'])
            ->assertStatus(401);
    }

    // The 6th attempt hits the limiter -> 429 (and is still audited).
    $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'wrong'])
        ->assertStatus(429);

    expect(AuditLog::where('event', 'failed_password')
        ->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('dataKey and raw password are never transmitted to the server', function () {
    // Create sends ONLY the wrapping blob + verifier, never the dataKey/password.
    Livewire::test(CreateSecret::class)
        ->actingAs($this->user)
        ->set('ciphertext', base64_encode(random_bytes(32)))
        ->set('iv', base64_encode(random_bytes(12)))
        ->set('wrapped_key', base64_encode(random_bytes(48)))
        ->set('wrap_iv', base64_encode(random_bytes(12)))
        ->set('salt', base64_encode(random_bytes(16)))
        ->set('password_hash', 'verifier')
        ->call('save')
        ->assertHasNoErrors();

    // The component exposes no `password` (raw) or `dataKey` property — those
    // are never part of the transmitted contract.
    $component = Livewire::test(CreateSecret::class)->actingAs($this->user);
    expect(property_exists($component->instance(), 'password'))->toBeFalse();
    expect(property_exists($component->instance(), 'dataKey'))->toBeFalse();

    // The persisted row has no raw-password column, and the verifier is not the
    // raw password. The dataKey never exists server-side at all.
    $secret = Secret::first();
    expect($secret->getAttributes())->not->toHaveKey('password');
    expect($secret->password_hash)->toBe('verifier');
    expect($secret->password_hash)->not->toBe('raw-password-never-sent');

    // Unlock transmits only the verifier, never a raw password field.
    $resp = $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'verifier']);
    $resp->assertStatus(200);
    expect($resp->json())->not->toHaveKey('password');
    expect($resp->json())->not->toHaveKey('dataKey');
});
