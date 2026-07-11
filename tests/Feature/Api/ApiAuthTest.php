<?php

use App\Models\ApiKey;
use App\Models\User;

/*
 * Slice 6 — Public REST API: authentication + scope gating (RED: not executed;
 * PHP/Composer deferred per environment constraint).
 *
 * Model under test: ApiKeyAuth + CheckApiScope middleware on /api/secrets.
 *   - missing Authorization header        -> 401
 *   - invalid / unrecognised token        -> 401
 *   - valid token lacking the scope       -> 403
 *   - valid token with the scope          -> passes through
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter ApiAuth
 */

test('POST /api/secrets without a token returns 401', function () {
    $this->postJson('/api/secrets', [
        'encrypted_payload' => base64_encode(random_bytes(32)),
        'iv' => base64_encode(random_bytes(12)),
    ])->assertStatus(401);
});

test('POST /api/secrets with a malformed Authorization header returns 401', function () {
    $this->withHeader('Authorization', 'Token abc123')
        ->postJson('/api/secrets', [
            'encrypted_payload' => base64_encode(random_bytes(32)),
            'iv' => base64_encode(random_bytes(12)),
        ])->assertStatus(401);
});

test('POST /api/secrets with an invalid token returns 401', function () {
    // A token whose hash matches no stored key_hash.
    $this->withHeader('Authorization', 'Bearer sec_'.rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '='))
        ->postJson('/api/secrets', [
            'encrypted_payload' => base64_encode(random_bytes(32)),
            'iv' => base64_encode(random_bytes(12)),
        ])->assertStatus(401);
});

test('POST /api/secrets with a key lacking secrets:create returns 403', function () {
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => User::factory()->create()->getKey(),
        'name' => 'read-only-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:read'], // no create
        'last_used_at' => null,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->postJson('/api/secrets', [
            'encrypted_payload' => base64_encode(random_bytes(32)),
            'iv' => base64_encode(random_bytes(12)),
        ])->assertStatus(403);
});

test('GET /api/secrets/{id} with a key that only has secrets:create returns 403', function () {
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => User::factory()->create()->getKey(),
        'name' => 'create-only-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:create'], // no read
        'last_used_at' => null,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->getJson('/api/secrets/whatever')
        ->assertStatus(403);
});

test('a valid token with the right scope passes through (200/4xx business, not 401/403)', function () {
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => User::factory()->create()->getKey(),
        'name' => 'good-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:create'],
        'last_used_at' => null,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->postJson('/api/secrets', [
            'encrypted_payload' => base64_encode(random_bytes(32)),
            'iv' => base64_encode(random_bytes(12)),
        ])
        // Authenticated + scoped correctly: must NOT be 401 or 403. It will be
        // 201 (created) since the body is valid.
        ->assertStatus(201);
});
