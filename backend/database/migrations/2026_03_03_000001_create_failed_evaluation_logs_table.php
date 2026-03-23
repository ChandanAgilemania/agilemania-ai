<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('failed_evaluation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('focus_area_code', 50);
            $table->unsignedSmallInteger('expected_dimension_count');
            $table->unsignedSmallInteger('returned_dimension_count');
            $table->json('missing_dimension_codes')->nullable();
            $table->text('raw_response_excerpt')->nullable();
            $table->string('error_type', 50)->default('DIMENSION_MISMATCH');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_evaluation_logs');
    }
};
