<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->string('razorpay_order_id')->unique();
                $table->string('razorpay_payment_id')->nullable()->unique();
                $table->string('razorpay_signature')->nullable();
                $table->integer('amount_paise');
                $table->string('currency', 10)->default('INR');
                $table->string('plan')->default('pro');
                $table->integer('credits_granted')->default(20);
                $table->string('status', 20)->default('created');
                $table->timestamps();
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
