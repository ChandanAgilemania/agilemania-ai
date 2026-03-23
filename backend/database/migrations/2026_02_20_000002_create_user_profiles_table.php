<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->string('linkedin_url')->nullable()->unique();
            $table->string('cv_path')->nullable();
            $table->string('focus_area')->nullable();
            $table->string('target_role')->nullable();
            $table->string('location')->nullable();
            $table->string('parsed_name')->nullable();
            $table->string('parsed_age')->nullable();
            $table->string('parsed_phone')->nullable();
            $table->string('parsed_email')->nullable();
            $table->integer('parsed_experience_years')->nullable();
            $table->string('parsed_qualification', 500)->nullable();
            $table->string('parsed_institute', 500)->nullable();
            $table->string('parsed_job_title')->nullable();
            $table->json('parsed_certifications')->nullable();
            $table->json('raw_parse_response')->nullable();
            $table->enum('status', ['pending', 'parsed', 'confirmed'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
