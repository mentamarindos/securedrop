<?php

use App\Models\Secret;
use App\Models\User;

uses(\Tests\TestCase::class);

test('create route returns 429 after exceeding the per-minute budget', function () {
    // Verified user so the `verified` middleware does not pre-empt the throttle.
    $user = User::factory()->create(['email_verified_at' => now()]);

    // `create` limiter = 20/min/IP: 20 allowed, 21st hits 429.
    for ($i = 0; $i < 20; $i++) {
        $this->actingAs($user)->get('/secrets/create')->assertOk();
    }

    $this->actingAs($user)->get('/secrets/create')->assertStatus(429);
});

test('view route returns 429 after exceeding the per-minute budget', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $secret = Secret::factory()->for($user, 'owner')->create([
        'expires_at' => now()->addYear(),
        'max_views' => 1000,
    ]);

    // `view` limiter = 60/min/IP: 60 allowed, 61st hits 429.
    for ($i = 0; $i < 60; $i++) {
        $this->actingAs($user)->get('/s/'.$secret->getKey())->assertOk();
    }

    $this->actingAs($user)->get('/s/'.$secret->getKey())->assertStatus(429);
});
