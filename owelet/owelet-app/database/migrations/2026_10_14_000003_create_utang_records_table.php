<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('utang_records')) Schema::create('utang_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('amount', 10, 2);
            $table->date('date_borrowed');
            $table->date('due_date')->index();
            $table->text('notes')->nullable();

            // Late interest: 'default' = use Settings, 'custom' = this record's own rate, 'none' = no interest
            $table->enum('interest_mode', ['default', 'custom', 'none'])->default('default');
            $table->decimal('interest_rate', 5, 2)->nullable();
            $table->unsignedSmallInteger('interest_period_days')->nullable();

            // Filled in when the utang is fully paid, so the interest stops growing.
            $table->decimal('interest_frozen', 10, 2)->nullable();
            $table->date('interest_settled_on')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utang_records');
    }
};
