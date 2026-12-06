<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sms_logs')) Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('utang_id')->nullable()->constrained('utang_records')->nullOnDelete()->cascadeOnUpdate();
            $table->string('phone', 20);
            $table->text('message');
            $table->enum('status', ['prepared', 'sent', 'failed'])->default('prepared')->index();
            $table->text('provider_response')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
