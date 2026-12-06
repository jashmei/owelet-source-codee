<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Store items (managed in Point of Sale > Items) and the items taken on each utang.
 * The item name and price are COPIED into utang_items, so changing a price later
 * never changes an old utang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('items')) Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (!Schema::hasTable('utang_items')) Schema::create('utang_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utang_id')->constrained('utang_records')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete()->cascadeOnUpdate();
            $table->string('item_name', 100);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('quantity', 8, 2);
            $table->decimal('line_total', 10, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utang_items');
        Schema::dropIfExists('items');
    }
};
