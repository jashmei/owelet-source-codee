<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phone (web push) alerts: one row per phone/browser, a once-a-day guard, and the push keys. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->char('endpoint_hash', 64)->unique();
                $table->text('endpoint');
                $table->string('p256dh', 255);
                $table->string('auth', 255);
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('push_notices')) {
            Schema::create('push_notices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('kind', 30);
                $table->date('day');
                $table->timestamp('created_at')->nullable();
                $table->unique(['user_id', 'kind', 'day']);
            });
        }

        if (!Schema::hasTable('push_config')) {
            Schema::create('push_config', function (Blueprint $table) {
                $table->string('name', 40)->primary();
                $table->text('value');
            });
        }
    }

    public function down(): void
    {
        // Deliberately does nothing: keep the data.
    }
};
