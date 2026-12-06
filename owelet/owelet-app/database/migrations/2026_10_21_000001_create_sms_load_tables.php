<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SMS Phases 5 and 6 - load (prepaid credit) tracking and GCash top-up records. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sms_load_entries')) {
            Schema::create('sms_load_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sms_profile_id')->nullable()->constrained('sms_profiles')->nullOnDelete();
                $table->string('kind', 14)->default('topup');           // topup | balance_check
                $table->decimal('amount', 10, 2);
                $table->date('entry_date');
                $table->string('method', 10)->nullable();               // gcash | cash | store | promo | other (top-ups only)
                $table->string('reference', 40)->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['sms_profile_id', 'entry_date']);
            });
        }

        if (!Schema::hasTable('sms_gcash_topups')) {
            Schema::create('sms_gcash_topups', function (Blueprint $table) {
                $table->id();
                $table->string('reference_no', 20)->unique();           // GCash reference number, letters/digits only
                $table->decimal('amount', 10, 2);                       // what left the GCash wallet
                $table->decimal('fee', 8, 2)->default(0);               // any fee, already included in amount
                $table->date('topped_up_on');
                $table->foreignId('sms_profile_id')->nullable()->constrained('sms_profiles')->nullOnDelete();
                $table->foreignId('load_entry_id')->nullable()->unique()->constrained('sms_load_entries')->nullOnDelete();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('sms_profiles') && !Schema::hasColumn('sms_profiles', 'low_load_alert')) {
            Schema::table('sms_profiles', function (Blueprint $table) {
                $table->decimal('low_load_alert', 8, 2)->nullable();    // warn when the estimate drops below this
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: these tables hold records the owner typed in.
    }
};
