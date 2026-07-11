<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tamper-evident lifecycle ledger. Queryable by owner via the secret_id
     * -> owner_id join. metadata holds ip_hash / ua / ts for each event.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // string(64) to match secrets.id (Slice 2 secure-id widening).
            $table->string('secret_id', 64)->nullable()->constrained('secrets')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // created | viewed | downloaded | deleted | expired | failed_password
            $table->string('event');
            $table->json('metadata')->nullable();

            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
