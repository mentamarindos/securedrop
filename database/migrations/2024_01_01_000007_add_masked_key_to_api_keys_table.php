<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a zero-knowledge display mask for API keys (Slice 6).
     *
     * The raw key is shown once at creation and never persisted. To let the
     * owner recognise a key in their list we store `masked_key` — a NON-REVERSIBLE
     * hint derived from a separate SHA-256 of the plaintext (first 4 hex chars),
     * rendered as `sec_••••abcd`. It reveals nothing about the real key.
     */
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->string('masked_key')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn('masked_key');
        });
    }
};
