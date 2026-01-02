<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Main settings table
        Schema::create('netpoints_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            
            // Master toggle
            $table->boolean('is_enabled')->default(false);
            
            // Points earning settings
            $table->decimal('points_per_shilling', 10, 4)->default(1.0);
            $table->integer('points_expiry_days')->nullable();
            
            // Feature toggles
            $table->boolean('enable_purchase_points')->default(true);
            $table->boolean('enable_referral_bonus')->default(false);
            $table->boolean('enable_new_client_bonus')->default(false);
            $table->boolean('enable_leaderboard')->default(false);
            $table->boolean('enable_time_rewards')->default(true);
            $table->boolean('enable_data_rewards')->default(true);
            $table->boolean('enable_balance_rewards')->default(true);
            
            // Award settings
            $table->boolean('award_on_first_purchase')->default(true);
            $table->boolean('award_on_renewal')->default(true);
            
            // Referral settings
            $table->integer('referral_bonus_points')->default(100);
            $table->integer('referee_bonus_points')->default(50);
            $table->integer('min_referrals_for_bonus')->default(1);
            
            // New client bonus
            $table->integer('new_client_bonus_points')->default(50);
            $table->boolean('new_client_bonus_on_first_purchase')->default(true);
            
            // Leaderboard settings
            $table->enum('leaderboard_period', ['weekly', 'monthly', 'all_time'])->default('monthly');
            $table->integer('leaderboard_top_count')->default(10);
            $table->boolean('leaderboard_show_prizes')->default(false);
            
            // Promo multiplier
            $table->decimal('bonus_multiplier', 5, 2)->default(1.0);
            $table->timestamp('bonus_start_date')->nullable();
            $table->timestamp('bonus_end_date')->nullable();
            
            // Minimum redemption
            $table->integer('min_redemption_points')->default(100);
            
            $table->timestamps();
            
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->unique('created_by');
        });

        // 2. Customer points balance
        Schema::create('netpoints_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('created_by');
            $table->integer('available_points')->default(0);
            $table->integer('lifetime_earned')->default(0);
            $table->integer('lifetime_redeemed')->default(0);
            $table->integer('referral_count')->default(0);
            $table->integer('referral_points_earned')->default(0);
            $table->string('referral_code', 20)->unique()->nullable();
            $table->unsignedBigInteger('referred_by')->nullable();
            $table->timestamps();
            
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('referred_by')->references('id')->on('customers')->onDelete('set null');
            $table->unique(['customer_id', 'created_by']);
        });

        // 3. Transaction history
        Schema::create('netpoints_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('created_by');
            $table->enum('type', ['earned', 'redeemed', 'bonus', 'expired', 'adjustment', 'referral', 'new_client']);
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

        // 4. Package-specific rules
        Schema::create('netpoints_package_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('package_id');
            $table->unsignedBigInteger('created_by');
            $table->boolean('is_active')->default(true);
            $table->decimal('multiplier', 5, 2)->default(1.0);
            $table->integer('bonus_points')->default(0);
            $table->timestamps();
            
            $table->foreign('package_id')->references('id')->on('packages')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['package_id', 'created_by']);
        });

        // 5. Rewards catalog
        Schema::create('netpoints_rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['account_credit', 'time_extension', 'data_bonus']);
            $table->integer('points_required');
            $table->decimal('value', 10, 2)->default(0);
            $table->enum('time_unit', ['minutes', 'hours', 'days'])->nullable();
            $table->integer('data_amount_mb')->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('usage_limit')->nullable();
            $table->integer('times_redeemed')->default(0);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('package_id')->references('id')->on('packages')->onDelete('set null');
        });

        // 6. Redemption history
        Schema::create('netpoints_redemptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('reward_id');
            $table->unsignedBigInteger('created_by');
            $table->integer('points_used');
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->string('redemption_code', 20)->unique();
            $table->json('reward_details')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('reward_id')->references('id')->on('netpoints_rewards')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        }); 

        // 7. Leaderboard prizes
        Schema::create('netpoints_leaderboard_prizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->integer('position');
            $table->string('prize_name');
            $table->text('prize_description')->nullable();
            $table->enum('prize_type', ['points', 'time', 'data', 'custom'])->default('points');
            $table->decimal('prize_value', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['created_by', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('netpoints_leaderboard_prizes');
        Schema::dropIfExists('netpoints_redemptions');
        Schema::dropIfExists('netpoints_rewards');
        Schema::dropIfExists('netpoints_package_rules');
        Schema::dropIfExists('netpoints_transactions');
        Schema::dropIfExists('netpoints_balances');
        Schema::dropIfExists('netpoints_settings');
    }
};