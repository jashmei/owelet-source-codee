<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings a database that was created by hand, by the old PHP app, or by a half-finished
 * migration up to what the Laravel models expect. Never deletes anything and is safe to
 * run any number of times.
 */
class SchemaRepair
{
    /** Tables whose models use Laravel's created_at / updated_at. */
    private const TIMESTAMPED = [
        'users', 'customers', 'utang_records', 'payments', 'sms_logs',
        'settings', 'items', 'sales', 'expenses',
    ];

    /** @return string[] Human-readable list of what was changed. */
    public static function run(): array
    {
        $log = [];

        if (Schema::hasTable('users')) {
            if (!Schema::hasColumn('users', 'username')) {
                Schema::table('users', fn (Blueprint $t) => $t->string('username', 50)->nullable()->after('name'));
                $log[] = 'Added users.username';
            }
            if (!Schema::hasColumn('users', 'remember_token')) {
                Schema::table('users', fn (Blueprint $t) => $t->rememberToken());
                $log[] = 'Added users.remember_token';
            }
            if (!Schema::hasColumn('users', 'email')) {
                Schema::table('users', fn (Blueprint $t) => $t->string('email')->nullable());
                $log[] = 'Added users.email';
            } elseif (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(255) NULL');
                } catch (\Throwable $e) {
                    // already optional, or cannot be changed - not needed for login
                }
            }
            if (!self::hasIndex('users', 'users_username_unique')) {
                try {
                    Schema::table('users', fn (Blueprint $t) => $t->unique('username'));
                    $log[] = 'Added unique index on users.username';
                } catch (\Throwable $e) {
                    // duplicates or already indexed - skip
                }
            }
        }

        foreach (self::TIMESTAMPED as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach (['created_at', 'updated_at'] as $col) {
                if (!Schema::hasColumn($table, $col)) {
                    Schema::table($table, fn (Blueprint $t) => $t->timestamp($col)->nullable());
                    $log[] = "Added {$table}.{$col}";
                }
            }
        }

        // Units of sale (kg, pcs ...): items, and the copies kept on utang items and sale items.
        foreach (['items', 'utang_items', 'sale_items'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'unit')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('unit', 20)->default('pcs'));
                $log[] = "Added {$table}.unit";
            }
        }

        return $log;
    }

    private static function hasIndex(string $table, string $index): bool
    {
        try {
            return collect(Schema::getIndexes($table))->contains(fn ($i) => $i['name'] === $index);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
