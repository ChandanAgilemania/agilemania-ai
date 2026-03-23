<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The evaluations table is managed outside standard migrations.
        // Only alter if the table exists and lacks the status column.
        if (Schema::hasTable('evaluations') && !Schema::hasColumn('evaluations', 'status')) {
            Schema::table('evaluations', function (Blueprint $table) {
                $table->string('status', 20)->default('completed')->after('user_id');
                $table->timestamp('started_at')->nullable()->after('status');
                $table->timestamp('completed_at')->nullable()->after('started_at');
                $table->index('status');
            });

            // Backfill existing rows as completed
            DB::table('evaluations')->update([
                'status' => 'completed',
                'completed_at' => DB::raw('created_at'),
                'started_at' => DB::raw('created_at'),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('evaluations') && Schema::hasColumn('evaluations', 'status')) {
            Schema::table('evaluations', function (Blueprint $table) {
                $table->dropIndex(['status']);
                $table->dropColumn(['status', 'started_at', 'completed_at']);
            });
        }
    }
};
