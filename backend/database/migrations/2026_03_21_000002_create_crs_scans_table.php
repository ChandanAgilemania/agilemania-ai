<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crs_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->json('answers_json');
            $table->decimal('d1_score', 5, 2)->nullable();
            $table->decimal('d2_score', 5, 2)->nullable();
            $table->decimal('d3_score', 5, 2)->nullable();
            $table->decimal('d4_score', 5, 2)->nullable();
            $table->decimal('d5_score', 5, 2)->nullable();
            $table->decimal('d6_score', 5, 2)->nullable();
            $table->decimal('final_risk_score', 5, 2)->nullable();
            $table->string('risk_band', 20)->nullable();
            $table->json('top_risk_drivers')->nullable();
            $table->json('protective_strengths')->nullable();
            $table->string('confidence_signal')->nullable();
            $table->json('report_json')->nullable();
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crs_scans');
    }
};
