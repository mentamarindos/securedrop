<?php

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\User;

/*
 * Slice 6 — Public REST API: delete (RED: not executed; PHP/Composer deferred
 * per environment constraint).
 *
 * Model under test: SecretApiController@destroy (DELETE /api/secrets/{id},
 * scope secrets:delete). Purges the secret + audits `deleted`. 404 for missing
 * ids and for ids owned by another key.
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter ApiSecretDelete
 */

test('DELETE /api/secrets/{id} with secrets:delete purges and audits', function () {
    $user = User::factory()->create();
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => $user->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:delete'],
        'last_used_at' => null,
    ]);

    $secret = Secret::factory()->create(['owner_id' => $user->getKey()]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->deleteJson('/api/secrets/'.$secret->getKey())
        ->assertStatus(200)
        ->assertJson(['deleted' => true]);

    expect(Secret::find($secret->getKey()))->toBeNull();

    expect(AuditLog::where('event', 'deleted')
        ->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('DELETE /api/secrets/{id} returns 404 for a missing secret', function () {
    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => User::factory()->create()->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:delete'],
        'last_used_at' => null,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->deleteJson('/api/secrets/missing')
        ->assertStatus(404);
});

test('DELETE /api/secrets/{id} returns 404 for a secret owned by another key', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $plaintext = ApiKey::generatePlaintextKey();
    ApiKey::create([
        'user_id' => $other->getKey(),
        'name' => 'test-key',
        'key_hash' => hash('sha256', $plaintext),
        'masked_key' => ApiKey::maskFor($plaintext),
        'scopes' => ['secrets:delete'],
        'last_used_at' => null,
    ]);

    $secret = Secret::factory()->create(['owner_id' => $owner->getKey()]);

    $this->withHeader('Authorization', 'Bearer '.$plaintext)
        ->deleteJson('/api/secrets/'.$secret->getKey())
        ->assertStatus(404);
});
