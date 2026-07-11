<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per successful secret view. IP is hashed (SHA-256 + per-app
     * salt) so we can count/throttle without storing raw client addresses.
     */
    public function up(): void
    {
        Schema::create('secret_views', function (Blueprint $table) {
            $table->id();

            // string(64) to match secrets.id (Slice 2 secure-id widening).
            $table->string('secret_id', 64)->constrained('secrets')->cascadeOnDelete();
            $table->timestamp('viewed_at')->nullable();
            $table->string('ip_hash');
            $table->text('user_agent');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_views');
    }
};
