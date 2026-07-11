<?php

use Illuminate\Support\Facades\Schema;

/*
 * Slice 1 schema assertions (RED — not executed: PHP/Composer toolchain is
 * deferred per environment constraint). Once the toolchain is available run:
 *   php artisan migrate && pest --filter DatabaseSchema
 */

test('secrets table has the expected columns', function () {
    $columns = [
        'id', 'owner_id', 'title', 'encrypted_payload', 'iv',
        'expires_at', 'max_views', 'current_views', 'password_hash',
        'wrapped_key', 'wrap_iv', 'salt', 'burn_after_read',
        'burn_after_download', 'created_at', 'updated_at',
    ];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('secrets', $column))
            ->toBeTrue("secrets table is missing column: {$column}");
    }
});

test('secrets primary key is the 12-char string id, not auto-increment', function () {
    $model = new \App\Models\Secret();

    expect($model->getKeyType())->toBe('string');
    expect($model->getIncrementing())->toBeFalse();
});

test('secret_files table has the expected columns', function () {
    $columns = ['id', 'secret_id', 'path', 'size', 'mime', 'checksum', 'created_at', 'updated_at'];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('secret_files', $column))
            ->toBeTrue("secret_files table is missing column: {$column}");
    }
});

test('secret_views table has the expected columns', function () {
    $columns = ['id', 'secret_id', 'viewed_at', 'ip_hash', 'user_agent', 'created_at', 'updated_at'];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('secret_views', $column))
            ->toBeTrue("secret_views table is missing column: {$column}");
    }
});

test('api_keys table has the expected columns', function () {
    $columns = ['id', 'user_id', 'name', 'key_hash', 'scopes', 'last_used_at', 'created_at', 'updated_at'];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('api_keys', $column))
            ->toBeTrue("api_keys table is missing column: {$column}");
    }
});

test('audit_logs table has the expected columns', function () {
    $columns = ['id', 'secret_id', 'user_id', 'event', 'metadata', 'created_at'];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('audit_logs', $column))
            ->toBeTrue("audit_logs table is missing column: {$column}");
    }
});

test('users table (Breeze default) exposes email_verified_at', function () {
    expect(Schema::hasColumn('users', 'email_verified_at'))
        ->toBeTrue('users table is missing email_verified_at (required for MustVerifyEmail)');
});
