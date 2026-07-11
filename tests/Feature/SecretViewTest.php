<?php

use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\SecretView;
use App\Models\User;

/*
 * Slice 2 — View flow + lifecycle (RED: not executed; PHP/Composer deferred).
 * Run: ./vendor/bin/pest --filter SecretView
 */

test('valid view returns payload and increments views + audits', function () {
    $secret = Secret::factory()->create([
        'encrypted_payload' => base64_encode(random_bytes(32)),
        'iv' => base64_encode(random_bytes(12)),
        'current_views' => 0,
        'max_views' => null,
        'password_hash' => null,
        'burn_after_read' => false,
    ]);

    $response = $this->get(route('secrets.show', $secret->getKey()));

    $response->assertOk();
    // The page embeds the ciphertext for client-side decryption.
    $response->assertSee($secret->encrypted_payload);

    expect($secret->fresh()->current_views)->toBe(1);
    expect(SecretView::where('secret_id', $secret->getKey())->exists())->toBeTrue();
    expect(AuditLog::where('event', 'viewed')->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('expired secret returns 410 and audits expired', function () {
    $secret = Secret::factory()->expired()->create();

    $this->get(route('secrets.show', $secret->getKey()))->assertStatus(410);
    expect(AuditLog::where('event', 'expired')->where('secret_id', $secret->getKey())->exists())->toBeTrue();
    // Physical purge is the Slice 7 scheduler job; on-view behavior is 410 + audit only.
    expect(Secret::where('id', $secret->getKey())->exists())->toBeTrue();
});

test('views exhausted purges secret and audits deleted', function () {
    $secret = Secret::factory()->create([
        'max_views' => 1,
        'current_views' => 1, // already exhausted
        'burn_after_read' => false,
    ]);

    $this->get(route('secrets.show', $secret->getKey()))->assertStatus(410);
    expect(Secret::where('id', $secret->getKey())->exists())->toBeFalse();
    expect(AuditLog::where('event', 'deleted')->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('burn after read deletes the secret after serving', function () {
    $secret = Secret::factory()->create([
        'encrypted_payload' => base64_encode(random_bytes(32)),
        'iv' => base64_encode(random_bytes(12)),
        'burn_after_read' => true,
        'current_views' => 0,
    ]);

    $response = $this->get(route('secrets.show', $secret->getKey()));
    $response->assertOk();
    $response->assertSee($secret->encrypted_payload);

    // Served once, then burned.
    expect(Secret::where('id', $secret->getKey())->exists())->toBeFalse();
    expect(AuditLog::where('event', 'deleted')->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('password-protected secret is gated until correct verifier proves', function () {
    $secret = Secret::factory()->create([
        'encrypted_payload' => base64_encode(random_bytes(32)),
        'iv' => base64_encode(random_bytes(12)),
        'wrapped_key' => base64_encode(random_bytes(48)),
        'wrap_iv' => base64_encode(random_bytes(12)),
        'salt' => base64_encode(random_bytes(16)),
        'password_hash' => 'correct-verifier',
        'burn_after_read' => false,
    ]);

    // Without unlock, the payload is NOT returned (challenge page only).
    $locked = $this->get(route('secrets.show', $secret->getKey()));
    $locked->assertOk();
    $locked->assertDontSee($secret->encrypted_payload);

    // Wrong verifier fails (401) and is audited.
    $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'wrong'])
        ->assertStatus(401);
    expect(AuditLog::where('event', 'failed_password')->where('secret_id', $secret->getKey())->exists())->toBeTrue();

    // Correct verifier unlocks and returns the wrapping blob (client unwraps).
    $this->postJson(route('secrets.unlock', $secret->getKey()), ['password_hash' => 'correct-verifier'])
        ->assertStatus(200)
        ->assertJson(['wrapped_key' => $secret->wrapped_key]);

    $unlocked = $this->withSession(['unlocked_secret_'.$secret->getKey() => true])
        ->get(route('secrets.show', $secret->getKey()));
    $unlocked->assertSee($secret->encrypted_payload);
});
