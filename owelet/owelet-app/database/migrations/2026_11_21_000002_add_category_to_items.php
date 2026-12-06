<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What kind of food / product an item is (Drinks, Snacks, Canned goods ...), used by the Point of Sale filter. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'category')) {
            Schema::table('items', fn (Blueprint $t) => $t->string('category', 40)->nullable()->index());
        }
    }

    public function down(): void
    {
        // Deliberately does nothing: keep the data.
    }
};
