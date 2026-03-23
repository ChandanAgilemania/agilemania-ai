<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Guard: dimensions table is created manually (no migration), skip if absent (e.g. in test SQLite)
        if (!Schema::hasTable('dimensions')) {
            return;
        }

        if (Schema::hasColumn('dimensions', 'focus_area_id')) {
            return;
        }

        Schema::table('dimensions', function (Blueprint $table) {
            $table->integer('focus_area_id')->nullable()->after('id');
            $table->foreign('focus_area_id')
                ->references('id')
                ->on('focus_areas')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('dimensions') || !Schema::hasColumn('dimensions', 'focus_area_id')) {
            return;
        }

        Schema::table('dimensions', function (Blueprint $table) {
            $table->dropForeign(['focus_area_id']);
            $table->dropColumn('focus_area_id');
        });
    }
};
