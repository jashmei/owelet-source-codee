<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SMS Phase 3 - message history & status model.
 *
 * ADDITIVE ONLY. No row is deleted and no customer / utang / payment / POS table is touched.
 *
 *  - sms_logs.status was an enum('prepared','sent','failed'). It becomes a short text column so
 *    that new statuses (opened, skipped, cancelled ...) can be added later without another migration.
 *    Every existing value stays exactly as it was.
 *  - Each message now keeps its OWN copy of the sender (number + label), so changing SIM later never
 *    rewrites history.
 *  - method (manual / gateway), attempts, unit_cost (the cost per text at that time), failure_reason, opened_at, confirmed_at, segments and a
 *    database-level duplicate guard (dedupe_key) are added.
 *
 * Safe to run more than once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sms_logs')) {
            return;
        }

        // 1) enum -> short text (keeps the default and the index)
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->string('status', 20)->default('prepared')->change();
        });

        // 2) new columns, each added only if it is missing
        $add = function (string $column, callable $define) {
            if (!Schema::hasColumn('sms_logs', $column)) {
                Schema::table('sms_logs', fn (Blueprint $table) => $define($table));
            }
        };

        $add('sms_profile_id', fn (Blueprint $t) => $t->foreignId('sms_profile_id')->nullable()->constrained('sms_profiles')->nullOnDelete());
        $add('sender_phone',   fn (Blueprint $t) => $t->string('sender_phone', 12)->nullable());
        $add('sender_label',   fn (Blueprint $t) => $t->string('sender_label', 60)->nullable());
        $add('method',         fn (Blueprint $t) => $t->string('method', 10)->nullable());           // manual | gateway
        $add('attempts',       fn (Blueprint $t) => $t->unsignedSmallInteger('attempts')->default(0));
        $add('segments',       fn (Blueprint $t) => $t->unsignedTinyInteger('segments')->default(1)); // how many 160-character texts it costs
        $add('unit_cost',      fn (Blueprint $t) => $t->decimal('unit_cost', 8, 2)->nullable());        // PHP per text when it was made (a copy; changing the rate later changes nothing)
        $add('failure_reason', fn (Blueprint $t) => $t->string('failure_reason', 255)->nullable());
        $add('status_note',    fn (Blueprint $t) => $t->string('status_note', 255)->nullable());     // why it was skipped / cancelled
        $add('opened_at',      fn (Blueprint $t) => $t->dateTime('opened_at')->nullable());
        $add('confirmed_at',   fn (Blueprint $t) => $t->dateTime('confirmed_at')->nullable());
        $add('dedupe_key',     fn (Blueprint $t) => $t->string('dedupe_key', 60)->nullable()->unique());

        // 3) describe the history that already exists (only rows the new columns have not described yet)
        DB::table('sms_logs')->whereNull('method')->whereIn('status', ['sent', 'failed'])
            ->update(['method' => 'gateway', 'attempts' => 1]);
    }

    public function down(): void
    {
        // Intentionally empty: the new columns hold history. Dropping them would lose information.
    }
};
