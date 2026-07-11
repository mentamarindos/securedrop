<?php

use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\User;

/*
 * Slice 2 — Delete flow (RED: not executed; PHP/Composer deferred).
 * Run: ./vendor/bin/pest --filter SecretDelete
 */

test('owner can manually delete a secret and it is audited', function () {
    $owner = User::factory()->create();
    $secret = Secret::factory()->create(['owner_id' => $owner->getKey()]);

    $this->actingAs($owner)
        ->post(route('secrets.destroy', $secret->getKey()))
        ->assertRedirect();

    expect(Secret::where('id', $secret->getKey())->exists())->toBeFalse();
    expect(AuditLog::where('event', 'deleted')->where('secret_id', $secret->getKey())->exists())->toBeTrue();
});

test('non-owner cannot delete a secret', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $secret = Secret::factory()->create(['owner_id' => $owner->getKey()]);

    $this->actingAs($other)
        ->post(route('secrets.destroy', $secret->getKey()))
        ->assertForbidden();

    expect(Secret::where('id', $secret->getKey())->exists())->toBeTrue();
    expect(AuditLog::where('event', 'deleted')->where('secret_id', $secret->getKey())->exists())->toBeFalse();
});
