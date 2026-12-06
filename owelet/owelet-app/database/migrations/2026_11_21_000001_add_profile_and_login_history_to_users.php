<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Adds a phone number to the profile and remembers the previous sign-in (time, IP, device). */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
            if (!Schema::hasColumn('users', 'previous_login_at')) {
                $table->timestamp('previous_login_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable();
            }
            if (!Schema::hasColumn('users', 'last_login_agent')) {
                $table->string('last_login_agent', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Deliberately does nothing: keep the data.
    }
};
