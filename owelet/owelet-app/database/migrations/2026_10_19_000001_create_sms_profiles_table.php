<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SMS Phase 1 - the owner's sending numbers / SIMs.
 *
 * ADDITIVE ONLY: this creates one new table. No existing table or row is changed.
 * A profile is never hard-deleted by the app (it is "archived"), so later phases can
 * safely point message history at it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sms_profiles')) {
            return;   // safe to re-run
        }

        Schema::create('sms_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('label', 60);                       // "My Globe SIM"
            $table->string('phone_number', 12);                // always 639XXXXXXXXX
            $table->string('carrier', 20)->nullable();         // Globe, Smart, TNT ...
            $table->string('device_type', 10)->default('android');   // android | iphone
            $table->unsignedTinyInteger('sim_slot')->nullable();     // 1 or 2 on a dual-SIM phone
            $table->string('plan_type', 10)->default('prepaid');     // prepaid | postpaid
            $table->decimal('sms_rate', 8, 2)->nullable();     // PHP per text, for cost estimates later
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(false)->index();   // the number used for sending right now
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_profiles');
    }
};
