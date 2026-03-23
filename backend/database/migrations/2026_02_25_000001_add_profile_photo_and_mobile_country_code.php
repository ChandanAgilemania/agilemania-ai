<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('cv_path');
            $table->string('parsed_mobile_country_code', 10)->nullable()->after('parsed_phone');
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'parsed_mobile_country_code']);
        });
    }
};
