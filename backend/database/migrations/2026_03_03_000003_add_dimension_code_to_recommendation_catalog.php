<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('recommendation_catalog') && !Schema::hasColumn('recommendation_catalog', 'dimension_code')) {
            Schema::table('recommendation_catalog', function (Blueprint $table) {
                $table->string('dimension_code', 30)->nullable()->after('dimension_alias');
                $table->index(['focus_area_code', 'dimension_code', 'gap_type'], 'rc_code_lookup');
            });

            // Backfill dimension_code from focus_area_dimension_alias_map
            if (Schema::hasTable('focus_area_dimension_alias_map')) {
                DB::statement('
                    UPDATE recommendation_catalog rc
                    JOIN focus_area_dimension_alias_map am
                      ON am.focus_area_code = rc.focus_area_code
                     AND am.dimension_alias = rc.dimension_alias
                    SET rc.dimension_code = am.dimension_code
                ');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recommendation_catalog') && Schema::hasColumn('recommendation_catalog', 'dimension_code')) {
            Schema::table('recommendation_catalog', function (Blueprint $table) {
                $table->dropIndex('rc_code_lookup');
                $table->dropColumn('dimension_code');
            });
        }
    }
};
