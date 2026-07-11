<?php

use App\Models\ApiKey;
use App\Models\Secret;
use App\Models\User;

/*
 * Slice 6 — Public REST API: metadata read (RED: not executed; PHP/Composer
 * deferred per environment constraint).
 *
 * Model under test: SecretApiController@show (GET /api/secrets/{id}, scope
 * secrets:read). MUST return METADATA ONLY — never the encrypted payload, the
 * iv, or the wrapped key (those need the URL fragment key held by the
 * recipient). 404 for missing ids.
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter ApiSecretMetadata
 */

test('GET /api/secrets/{id} returns metadata and never the payload', function () {
    $user = User::factory()->create();
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => $user->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:read'],
        'last_used_at' => null,
    ]);

    $secret = Secret::factory()->create([
        'owner_id' => $user->getKey(),
        'title' => 'meta secret',
        'encrypted_payload' => base64_encode(random_bytes(32)),
        'iv' => base64_encode(random_bytes(12)),
        'wrapped_key' => base64_encode(random_bytes(48)),
        'password_hash' => 'verifier',
        'burn_after_read' => false,
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->getJson('/api/secrets/'.$secret->getKey());

    $response->assertStatus(200)
        ->assertJsonStructure([
            'id', 'title', 'type', 'created_at', 'expires_at',
            'max_views', 'current_views', 'status',
        ])
        // CRITICAL zero-knowledge assertion: no ciphertext or key material ever
        // leaves the API metadata endpoint.
        ->assertJsonMissing(['encrypted_payload', 'iv', 'wrapped_key', 'wrap_iv', 'salt', 'password_hash']);

    // The metadata reflects the row without leaking crypto material.
    expect($response->json('title'))->toBe('meta secret');
    expect($response->json('type'))->toBe('text');
});

test('GET /api/secrets/{id} returns 404 for a missing secret', function () {
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => User::factory()->create()->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:read'],
        'last_used_at' => null,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->getJson('/api/secrets/does-not-exist')
        ->assertStatus(404);
});

test('GET /api/secrets/{id} returns 404 for a secret owned by another key', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => $other->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:read'],
        'last_used_at' => null,
    ]);

    $secret = Secret::factory()->create(['owner_id' => $owner->getKey()]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->getJson('/api/secrets/'.$secret->getKey())
        ->assertStatus(404);
});
