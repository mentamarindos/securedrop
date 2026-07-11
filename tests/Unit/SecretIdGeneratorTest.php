<?php

use App\Services\SecretIdGenerator;

/*
 * Slice 2 — SecureId generator (RED: not executed; PHP/Composer deferred).
 * Run with: ./vendor/bin/pest --filter SecretIdGenerator
 */

test('generated id has at least 112 bits of entropy', function () {
    expect(SecretIdGenerator::entropyBits())->toBeGreaterThanOrEqual(112);
    expect(SecretIdGenerator::entropyBits())->toBe(128);
});

test('generated id is url-safe base64url and well-formed', function () {
    $id = SecretIdGenerator::generate();

    // 16 raw bytes -> 22 base64url chars (no padding).
    expect(strlen($id))->toBe(22);
    expect(SecretIdGenerator::isValid($id))->toBeTrue();
    expect($id)->toMatch('/^[A-Za-z0-9_-]+$/');
    // No base64 padding or URL-unsafe chars.
    expect($id)->not->toContain('=');
    expect($id)->not->toContain('+');
    expect($id)->not->toContain('/');
});

test('generated ids are non-sequential and unique', function () {
    $a = SecretIdGenerator::generate();
    $b = SecretIdGenerator::generate();

    expect($a)->not->toBe($b);
});

test('isValid rejects malformed ids', function () {
    expect(SecretIdGenerator::isValid(''))->toBeFalse();
    expect(SecretIdGenerator::isValid('short'))->toBeFalse();
    expect(SecretIdGenerator::isValid('invalid+chars'))->toBeFalse();
    expect(SecretIdGenerator::isValid(str_repeat('A', 100)))->toBeFalse();
});
