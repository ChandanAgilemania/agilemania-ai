<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skip if evaluations table doesn't exist (SQLite test DB)
        if (!Schema::hasTable('evaluations')) {
            return;
        }

        Schema::create('generated_cvs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('progress_step', 50)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->json('content_json')->nullable();
            $table->longText('final_cv_text')->nullable();
            $table->string('prompt_version', 50)->nullable();
            $table->string('model_name', 50)->nullable();
            $table->unsignedInteger('tokens_used')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'evaluation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_cvs');
    }
};
