<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'paid')->update(['role' => 'pro']);
    }

    public function down(): void
    {
        DB::table('users')
            ->whereIn('role', ['pro', 'pro_plus', 'elite'])
            ->update(['role' => 'paid']);
    }
};
