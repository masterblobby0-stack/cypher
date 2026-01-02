<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SMS Credits for each ISP/Company
        Schema::create('sms_credits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->integer('credits')->default(0); // SMS units balance
            $table->decimal('rate_per_sms', 8, 2)->default(0.40); // Resale rate per SMS
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // SMS Credit Transactions
        Schema::create('sms_credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->enum('type', ['purchase', 'usage', 'refund', 'bonus', 'adjustment']);
            $table->integer('credits');
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('reference')->nullable();
            $table->string('phone')->nullable();
            $table->text('description')->nullable();
            $table->integer('balance_after');
            $table->string('status')->default('completed');
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'created_at']);
            $table->index('type');
        });

        // SMS Delivery Log
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('phone', 20);
            $table->text('message');
            $table->integer('sms_count')->default(1); // Number of SMS units (for long messages)
            $table->string('gateway')->default('radiax');
            $table->string('message_id')->nullable();
            $table->string('status')->default('pending');
            $table->string('status_code')->nullable();
            $table->string('status_desc')->nullable();
            $table->decimal('cost', 8, 2)->default(0.40);
            $table->string('sender_id')->nullable();
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'status']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('sms_credit_transactions');
        Schema::dropIfExists('sms_credits');
    }
};
