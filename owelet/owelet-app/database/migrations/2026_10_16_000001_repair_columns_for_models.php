<?php

use App\Support\SchemaRepair;
use Illuminate\Database\Migrations\Migration;

/* Adds any column the models need but an older/hand-made table is missing. Safe to re-run. */
return new class extends Migration
{
    public function up(): void
    {
        SchemaRepair::run();
    }

    public function down(): void
    {
        // Intentionally empty.
    }
};
