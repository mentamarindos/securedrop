<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Encrypted file blobs live on disk (local dev / S3 prod); this table
     * records only the storage path + integrity metadata. Ciphertext never
     * leaves the disk in plaintext.
     */
    public function up(): void
    {
        Schema::create('secret_files', function (Blueprint $table) {
            $table->id();

            // string(64) to match secrets.id (Slice 2: secure ids are ~22-char
            // base64url strings, not bigint auto-increment).
            $table->string('secret_id', 64)->constrained('secrets')->cascadeOnDelete();
            $table->string('path');
            $table->bigInteger('size')->default(0);
            $table->string('mime');
            $table->string('checksum');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_files');
    }
};
