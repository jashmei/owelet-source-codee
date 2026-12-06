<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Claude handoff Phase 2 - Claude API accounts the owner has registered. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('claude_accounts')) {
            return;   // safe to re-run
        }

        Schema::create('claude_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_name', 100)->unique();
            $table->text('api_key');                                   // encrypted by the model, never plain text
            $table->unsignedBigInteger('quota_limit')->default(0);     // tokens; 0 = no quota set
            $table->unsignedBigInteger('used_tokens')->default(0);     // input + output tokens reported by the API
            $table->string('status', 12)->default('ACTIVE')->index();  // ACTIVE | NEAR_LIMIT | EXHAUSTED
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claude_accounts');
    }
};
