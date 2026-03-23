<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Replace 'Org' with 'Signal' in the seniority_signal enum.
     */
    public function up(): void
    {
        if (!Schema::hasTable('focus_area_dimensions')) {
            return;
        }

        // Update any existing 'Org' values to 'Signal' before altering the enum
        DB::statement("UPDATE focus_area_dimensions SET seniority_signal = 'Execution' WHERE seniority_signal = 'Org'");

        DB::statement("ALTER TABLE focus_area_dimensions MODIFY COLUMN seniority_signal ENUM('Execution','Influence','Strategy','Signal') NOT NULL DEFAULT 'Execution'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('focus_area_dimensions')) {
            return;
        }

        DB::statement("UPDATE focus_area_dimensions SET seniority_signal = 'Execution' WHERE seniority_signal = 'Signal'");

        DB::statement("ALTER TABLE focus_area_dimensions MODIFY COLUMN seniority_signal ENUM('Execution','Influence','Strategy','Org') NOT NULL DEFAULT 'Execution'");
    }
};
