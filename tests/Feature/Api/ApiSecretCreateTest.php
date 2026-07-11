<?php

use App\Models\ApiKey;
use App\Models\Secret;
use App\Models\User;

/*
 * Slice 6 — Public REST API: create (RED: not executed; PHP/Composer deferred
 * per environment constraint).
 *
 * Model under test: SecretApiController@store (POST /api/secrets, scope
 * secrets:create). The server stores ONLY the ciphertext the client already
 * encrypted; it never sees the plaintext or the decryption key. The endpoint
 * returns `{ id }` so the client can build `/s/{id}#key`.
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter ApiSecretCreate
 */

function apiTokenWithScopes(array $scopes): array
{
    $user = User::factory()->create();
    $plaintext = ApiKey::generatePlaintextKey();

    $key = ApiKey::create([
        'user_id' => $user->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => $scopes,
        'last_used_at' => null,
    ]);

    return [$key, $plaintext];
}

test('POST /api/secrets with secrets:create stores ciphertext and returns id', function () {
    [$key, $token] = apiTokenWithScopes(['secrets:create']);

    $plaintext = 'this-is-the-plaintext-never-stored';
    $ciphertext = base64_encode(random_bytes(32));

    $response = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/secrets', [
            'encrypted_payload' => $ciphertext,
            'iv' => base64_encode(random_bytes(12)),
            'title' => 'API secret',
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure(['id'])
        ->assertJsonMissing(['encrypted_payload', 'iv', 'wrapped_key']);

    $secret = Secret::find($response->json('id'));
    expect($secret)->not->toBeNull();

    // The server persisted exactly the ciphertext the client sent — NOT the
    // plaintext. Zero-knowledge preserved.
    expect($secret->encrypted_payload)->toBe($ciphertext);
    expect($secret->encrypted_payload)->not->toBe($plaintext);

    // Owned by the API key's user.
    expect($secret->owner_id)->toBe($key->user_id);

    // Audited as created.
    expect(\App\Models\AuditLog::where('event', 'created')
        ->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('POST /api/secrets stores Layer-2 wrapping blob when provided', function () {
    [$key, $token] = apiTokenWithScopes(['secrets:create']);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/secrets', [
            'encrypted_payload' => base64_encode(random_bytes(32)),
            'iv' => base64_encode(random_bytes(12)),
            'wrapped_key' => base64_encode(random_bytes(48)),
            'wrap_iv' => base64_encode(random_bytes(12)),
            'salt' => base64_encode(random_bytes(16)),
            'password_hash' => 'client-computed-gate-verifier',
        ])
        ->assertStatus(201);

    $secret = Secret::first();
    expect($secret->wrapped_key)->not->toBeNull();
    expect($secret->salt)->not->toBeNull();
    expect($secret->password_hash)->toBe('client-computed-gate-verifier');
});
