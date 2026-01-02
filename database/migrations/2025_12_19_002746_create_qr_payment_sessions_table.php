<?php
// database/migrations/xxxx_xx_xx_create_qr_payment_sessions_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_payment_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_token', 64)->unique();
            $table->string('device_mac')->index();
            $table->string('device_type')->nullable();
            $table->string('device_name')->nullable();
            $table->string('nas_ip');
            $table->unsignedBigInteger('router_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->enum('status', ['pending', 'scanned', 'processing', 'completed', 'expired', 'cancelled'])->default('pending');
            $table->string('payer_phone')->nullable();
            $table->string('payer_mac')->nullable();
            $table->string('checkout_request_id')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('router_id')->references('id')->on('routers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['device_mac', 'status']);
            $table->index(['session_token', 'status']);
        });

        Schema::create('subscription_device_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('primary_customer_id');
            $table->unsignedBigInteger('linked_customer_id'); 
            $table->string('link_token', 32)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->timestamp('linked_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('primary_customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('linked_customer_id')->references('id')->on('customers')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_device_links');
        Schema::dropIfExists('qr_payment_sessions');
    }
};