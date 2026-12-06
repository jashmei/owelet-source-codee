<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['items', 'utang_items', 'sale_items'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'unit')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('unit', 20)->default('pcs'));
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'unit')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('unit'));
            }
        }
    }
};
