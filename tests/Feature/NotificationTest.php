<?php

use App\Models\Secret;
use App\Models\User;
use App\Notifications\SecretActivity;
use Illuminate\Support\Facades\Notification;

/*
 * Slice 7 — Owner notifications (RED: not executed; PHP/Composer deferred per
 * environment constraint).
 *
 * Verifies the owner is notified on a successful (non-burn) VIEW and on a
 * manual DELETE, and — critically — that the notification payload NEVER leaks
 * key material (encrypted_payload / iv / wrapped_key / dataKey).
 *
 * Run (once PHP is available): ./vendor/bin/pest --filter Notification
 */

test('owner is notified on a non-burn view and the payload never leaks key material', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $ciphertext = base64_encode(random_bytes(32));
    $secret = Secret::factory()->create([
        'owner_id' => $owner->getKey(),
        'encrypted_payload' => $ciphertext,
        'iv' => base64_encode(random_bytes(12)),
        'burn_after_read' => false,
        'password_hash' => null,
    ]);

    $this->get(route('secrets.show', $secret->getKey()))->assertOk();

    Notification::assertSentTo($owner, SecretActivity::class, function (SecretActivity $n) use ($secret, $ciphertext) {
        // Only the non-secret label + event travel in the notification.
        $leaksPayload = isset($n->encrypted_payload) || isset($n->iv)
            || isset($n->wrapped_key) || isset($n->dataKey);

        $mail = $n->toMail($owner);
        $rendered = method_exists($mail, 'render') ? $mail->render() : '';

        return $n->event === 'viewed'
            && $n->title === $secret->title
            && $leaksPayload === false
            && ! str_contains($rendered, $ciphertext);
    });
});

test('owner is notified on manual delete and the payload never leaks key material', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $ciphertext = base64_encode(random_bytes(32));
    $secret = Secret::factory()->create([
        'owner_id' => $owner->getKey(),
        'encrypted_payload' => $ciphertext,
        'iv' => base64_encode(random_bytes(12)),
    ]);

    $this->actingAs($owner)
        ->post(route('secrets.destroy', $secret->getKey()))
        ->assertRedirect();

    Notification::assertSentTo($owner, SecretActivity::class, function (SecretActivity $n) use ($secret, $ciphertext) {
        $mail = $n->toMail($owner);
        $rendered = method_exists($mail, 'render') ? $mail->render() : '';

        return $n->event === 'deleted'
            && $n->title === $secret->title
            && ! isset($n->encrypted_payload)
            && ! str_contains($rendered, $ciphertext);
    });
});
