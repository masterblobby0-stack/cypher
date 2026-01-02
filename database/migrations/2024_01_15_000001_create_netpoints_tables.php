<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NetPoints Settings per ISP
        Schema::create('netpoints_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->boolean('is_enabled')->default(true);
            $table->decimal('points_per_shilling', 8, 2)->default(1);
            $table->decimal('redemption_rate', 8, 2)->default(0.5);
            $table->integer('min_redemption_points')->default(100);
            $table->integer('points_expiry_days')->nullable();
            $table->boolean('award_on_renewal')->default(true);
            $table->boolean('award_on_first_purchase')->default(true);
            $table->decimal('bonus_multiplier', 4, 2)->default(1.0);
            $table->timestamp('bonus_start_date')->nullable();
            $table->timestamp('bonus_end_date')->nullable();
            $table->integer('welcome_bonus_points')->default(0);
            $table->timestamps();
            
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });

        // Package-specific point rules
        Schema::create('netpoints_package_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('package_id');
            $table->unsignedBigInteger('created_by');
            $table->integer('bonus_points')->default(0);
            $table->decimal('multiplier', 4, 2)->default(1.0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('package_id')->references('id')->on('packages')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });

        // Customer NetPoints Balance
        Schema::create('netpoints_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('created_by');
            $table->integer('available_points')->default(0);
            $table->integer('lifetime_earned')->default(0);
            $table->integer('lifetime_redeemed')->default(0);
            $table->string('tier')->default('bronze');
            $table->timestamps();
            
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['customer_id', 'created_by']);
        });

        // NetPoints Transaction History
        Schema::create('netpoints_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('created_by');
            $table->enum('type', ['earned', 'redeemed', 'expired', 'bonus', 'adjustment']);
            $table->integer('points');
            $table->integer('balance_after'); 
            $table->string('description');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['customer_id', 'created_by', 'type']);
        });

        // Redemption Options/Rewards
        Schema::create('netpoints_rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['discount', 'free_package', 'account_credit', 'data_bonus']);
            $table->integer('points_required');
            $table->decimal('value', 10, 2);
            $table->unsignedBigInteger('package_id')->nullable();
            $table->integer('data_amount')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('usage_limit')->nullable();
            $table->integer('times_redeemed')->default(0);
            $table->timestamps();
            
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('package_id')->references('id')->on('packages')->onDelete('set null');
        });

        // Customer Redemptions
        Schema::create('netpoints_redemptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('reward_id');
            $table->unsignedBigInteger('created_by');
            $table->integer('points_used');
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
            $table->string('redemption_code')->unique();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('reward_id')->references('id')->on('netpoints_rewards')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('netpoints_redemptions');
        Schema::dropIfExists('netpoints_rewards');
        Schema::dropIfExists('netpoints_transactions');
        Schema::dropIfExists('netpoints_balances');
        Schema::dropIfExists('netpoints_package_rules');
        Schema::dropIfExists('netpoints_settings');
    }
};