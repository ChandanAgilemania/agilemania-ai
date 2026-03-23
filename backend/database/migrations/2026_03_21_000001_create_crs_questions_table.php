<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crs_questions', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('section_number');
            $table->string('section_name');
            $table->tinyInteger('question_number')->unique();
            $table->text('question_text');
            $table->json('options'); // [{label, risk_points}]
            $table->boolean('is_profile_only')->default(false);
            $table->boolean('is_optional')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('section_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crs_questions');
    }
};
