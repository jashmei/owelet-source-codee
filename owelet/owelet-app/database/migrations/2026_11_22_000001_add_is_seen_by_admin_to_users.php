<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds users.is_seen_by_admin (default false). A brand-new account starts as "not seen" so the admin gets a
 * red badge until they open the Accounts page. Everyone who already exists is marked as seen so old accounts
 * do not suddenly show up as new.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_seen_by_admin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_seen_by_admin')->default(false);
            });
            DB::table('users')->update(['is_seen_by_admin' => true]);
        }
    }

    public function down(): void
    {
        // Deliberately does nothing: keep the data.
    }
};
