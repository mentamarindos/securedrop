<?php

use App\Livewire\Dashboard;
use App\Models\Secret;
use App\Models\User;
use Livewire\Livewire;

uses(\Tests\TestCase::class);

test('dashboard shows the authenticated owner\'s secrets', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $owned = Secret::factory()->count(3)->for($owner, 'owner')->create();

    Livewire::actingAs($owner)
        ->test(Dashboard::class)
        ->assertSee($owned[0]->title)
        ->assertSee((string) $owner->secrets()->active()->count());
});

test('dashboard does not leak another user\'s secrets', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $other = User::factory()->create(['email_verified_at' => now()]);
    Secret::factory()->count(2)->for($owner, 'owner')->create(['title' => 'OWNER-ONLY-SECRET']);
    Secret::factory()->count(2)->for($other, 'owner')->create(['title' => 'OTHER-ONLY-SECRET']);

    Livewire::actingAs($owner)
        ->test(Dashboard::class)
        ->assertSee('OWNER-ONLY-SECRET')
        ->assertDontSee('OTHER-ONLY-SECRET');
});

test('owner can delete their own secret from the dashboard', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $secret = Secret::factory()->for($owner, 'owner')->create();

    Livewire::actingAs($owner)
        ->test(Dashboard::class)
        ->call('delete', $secret->getKey());

    expect(Secret::find($secret->getKey()))->toBeNull();
});

test('revoke performs a manual delete (MVP alias for true revocation)', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $secret = Secret::factory()->for($owner, 'owner')->create();

    Livewire::actingAs($owner)
        ->test(Dashboard::class)
        ->call('revoke', $secret->getKey());

    expect(Secret::find($secret->getKey()))->toBeNull();
});

test('qr modal renders an svg for a selected secret', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $secret = Secret::factory()->for($owner, 'owner')->create();

    Livewire::actingAs($owner)
        ->test(Dashboard::class)
        ->call('showQr', $secret->getKey())
        ->assertSee('svg');
});
