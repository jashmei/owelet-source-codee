<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payments')) Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utang_id')->constrained('utang_records')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('amount_paid', 10, 2);
            $table->date('payment_date')->index();
            $table->enum('payment_method', ['Cash', 'GCash', 'Other'])->default('Cash');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
