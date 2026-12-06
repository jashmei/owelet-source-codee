<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Claude handoff Phase 2 - one row per exported handoff ZIP. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('session_handoffs')) {
            return;   // safe to re-run
        }

        Schema::create('session_handoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claude_account_id')->constrained('claude_accounts')->cascadeOnDelete();
            $table->string('zip_filename', 191);
            $table->unsignedBigInteger('token_count_at_export')->default(0);
            $table->string('status', 10)->default('READY');            // READY | IMPORTED
            $table->timestamps();

            $table->index(['claude_account_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_handoffs');
    }
};
