<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* POS: daily sales (earnings) and daily expenses. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sales')) Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->date('sale_date')->index();
            $table->decimal('total', 10, 2);
            $table->decimal('amount_received', 10, 2);
            $table->enum('payment_method', ['Cash', 'GCash', 'Other'])->default('Cash');
            $table->timestamps();
        });

        if (!Schema::hasTable('sale_items')) Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete()->cascadeOnUpdate();
            $table->string('item_name', 100);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('quantity', 8, 2);
            $table->decimal('line_total', 10, 2);
        });

        if (!Schema::hasTable('expenses')) Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date')->index();
            $table->string('category', 50);
            $table->string('description', 150);
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
