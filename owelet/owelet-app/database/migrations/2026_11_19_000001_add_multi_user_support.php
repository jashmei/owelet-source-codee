<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables whose rows belong to one user. */
    private const OWNED = [
        'customers', 'utang_records', 'utang_items', 'payments',
        'sms_logs', 'sms_profiles', 'sms_load_entries', 'sms_gcash_topups',
        'items', 'sales', 'sale_items', 'expenses',
    ];

    public function up(): void
    {
        /* ---------- users ---------- */
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'google_id')) {
                $table->string('google_id', 64)->nullable()->unique();
            }
            if (!Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar', 500)->nullable();
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 10)->default('user')->index();        // user | admin
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status', 10)->default('active')->index();    // pending | active | suspended
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'login_count')) {
                $table->unsignedInteger('login_count')->default(0);
            }
        });

        // Google-only accounts have no password.
        try {
            Schema::table('users', fn (Blueprint $table) => $table->string('password')->nullable()->change());
        } catch (\Throwable) {
            // already optional
        }

        // Look-ups by email are now the main way in.
        try {
            Schema::table('users', fn (Blueprint $table) => $table->index('email', 'users_email_lookup'));
        } catch (\Throwable) {
            // already indexed
        }

        /* ---------- user_id on every data table ---------- */
        foreach (self::OWNED as $name) {
            if (Schema::hasTable($name) && !Schema::hasColumn($name, 'user_id')) {
                Schema::table($name, fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable()->index());
            }
        }

        /* ---------- per-user settings ---------- */
        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('setting_key', 50);
                $table->string('setting_value', 255);
                $table->timestamps();
                $table->unique(['user_id', 'setting_key']);
            });
        }

        /* ---------- items.name: unique per user instead of unique for everybody ---------- */
        if (Schema::hasTable('items') && Schema::hasColumn('items', 'user_id')) {
            try {
                Schema::table('items', fn (Blueprint $table) => $table->dropUnique('items_name_unique'));
            } catch (\Throwable) {
                // already dropped
            }
            try {
                Schema::table('items', fn (Blueprint $table) => $table->unique(['user_id', 'name'], 'items_user_name_unique'));
            } catch (\Throwable) {
                // already there
            }
        }

        /* ---------- hand everything that exists today to the current owner ---------- */
        $owner = DB::table('users')->orderBy('id')->value('id');

        if ($owner) {
            // The first user becomes the first admin, and is active.
            DB::table('users')->where('id', $owner)->update(['role' => 'admin', 'status' => 'active']);

            foreach (self::OWNED as $name) {
                if (Schema::hasTable($name)) {
                    DB::table($name)->whereNull('user_id')->update(['user_id' => $owner]);
                }
            }

            if (Schema::hasTable('settings') && DB::table('app_settings')->where('user_id', $owner)->doesntExist()) {
                $now = now();
                foreach (DB::table('settings')->get() as $row) {
                    DB::table('app_settings')->insert([
                        'user_id'       => $owner,
                        'setting_key'   => $row->setting_key,
                        'setting_value' => (string) $row->setting_value,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Deliberately does nothing: removing user_id would merge every business's data back together.
    }
};
