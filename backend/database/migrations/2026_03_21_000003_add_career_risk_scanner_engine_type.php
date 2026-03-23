<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE prompt_versions MODIFY COLUMN engine_type ENUM('EVALUATION','REPORTING','LINKEDIN_OPT','CV_OPT','CAREER_RISK_SCANNER') NOT NULL");
        }
        // SQLite has no ENUM type — columns are already untyped text, so no change needed.
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE prompt_versions MODIFY COLUMN engine_type ENUM('EVALUATION','REPORTING','LINKEDIN_OPT','CV_OPT') NOT NULL");
        }
    }
};
