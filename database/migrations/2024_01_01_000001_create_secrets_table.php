<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Secret rows are the zero-knowledge vault: the server stores ONLY
     * AES-256-GCM ciphertext + a non-secret title label. The decryption key
     * lives in the URL fragment and is never persisted (see design.md).
     */
    public function up(): void
    {
        Schema::create('secrets', function (Blueprint $table) {
            // Non-sequential, URL-safe CSPRNG id (>=112-bit entropy).
            // Widened to 64 chars in Slice 2 to hold the SecretIdGenerator
            // output (~22 base64url chars). The column width is just a
            // fallback container; the real id is generated client/server-side
            // via App\Services\SecretIdGenerator (never an auto-increment).
            $table->string('id', 64)->primary();

            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();

            // Non-secret label shown in the dashboard list (design decision #7).
            $table->string('title')->nullable();

            // Ciphertext blob (base64). Never plaintext.
            $table->text('encrypted_payload');

            // Initialization vector for the Layer-1 AES-256-GCM payload.
            $table->string('iv')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->integer('max_views')->nullable();
            $table->integer('current_views')->default(0);

            // Layer-2 gate only: a verifier of the optional password.
            // NOT the password itself.
            $table->string('password_hash')->nullable();

            // Layer-2 wrapped key material (design two-layer crypto model).
            $table->text('wrapped_key')->nullable();
            $table->string('wrap_iv')->nullable();
            $table->string('salt')->nullable();

            $table->boolean('burn_after_read')->default(false);
            $table->boolean('burn_after_download')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secrets');
    }
};
