<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'tutorial_done_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('tutorial_done_at')->nullable();
            });
            DB::table('users')->update(['tutorial_done_at' => now()]);
        }
    }

    public function down(): void
    {
        // Deliberately does nothing: keep the data.
    }
};
