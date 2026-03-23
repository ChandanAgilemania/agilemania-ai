<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('evaluations') && !Schema::hasColumn('evaluations', 'progress_step')) {
            Schema::table('evaluations', function (Blueprint $table) {
                $table->string('progress_step', 30)->nullable()->after('status');
                $table->text('error_message')->nullable()->after('completed_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('evaluations')) {
            Schema::table('evaluations', function (Blueprint $table) {
                if (Schema::hasColumn('evaluations', 'progress_step')) {
                    $table->dropColumn('progress_step');
                }
                if (Schema::hasColumn('evaluations', 'error_message')) {
                    $table->dropColumn('error_message');
                }
            });
        }
    }
};
