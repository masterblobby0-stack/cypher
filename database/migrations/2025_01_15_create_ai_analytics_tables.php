<?php
// database/migrations/2025_01_15_create_ai_analytics_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // AI Model Storage
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('model_type'); // revenue_forecast, churn_prediction, etc.
            $table->string('model_name');
            $table->string('version')->default('1.0');
            $table->longText('model_data')->nullable(); // Serialized model
            $table->json('hyperparameters')->nullable();
            $table->json('metrics')->nullable(); // accuracy, mae, rmse, etc.
            $table->decimal('accuracy', 8, 4)->nullable();
            $table->timestamp('trained_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->integer('training_samples')->default(0);
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->index(['model_type', 'created_by', 'is_active']);
        });

        // Predictions History
        Schema::create('ai_predictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('model_id');
            $table->string('prediction_type');
            $table->date('prediction_date');
            $table->date('target_date');
            $table->decimal('predicted_value', 15, 2);
            $table->decimal('actual_value', 15, 2)->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->json('prediction_details')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->foreign('model_id')->references('id')->on('ai_models')->onDelete('cascade');
            $table->index(['prediction_type', 'target_date', 'created_by']);
        });

        // Revenue Analytics Cache
        Schema::create('revenue_analytics', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('period_type'); // daily, weekly, monthly
            $table->decimal('total_revenue', 15, 2)->default(0);
            $table->decimal('pppoe_revenue', 15, 2)->default(0);
            $table->decimal('hotspot_revenue', 15, 2)->default(0);
            $table->integer('total_transactions')->default(0);
            $table->integer('new_customers')->default(0);
            $table->integer('churned_customers')->default(0);
            $table->integer('active_customers')->default(0);
            $table->decimal('arpu', 10, 2)->default(0); // Average Revenue Per User
            $table->decimal('arr', 15, 2)->default(0); // Annual Recurring Revenue
            $table->decimal('mrr', 15, 2)->default(0); // Monthly Recurring Revenue
            $table->json('package_breakdown')->nullable();
            $table->json('site_breakdown')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->unique(['date', 'period_type', 'created_by']);
            $table->index(['created_by', 'date']);
        });

        // Customer Analytics (for churn prediction)
        Schema::create('customer_analytics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->decimal('lifetime_value', 15, 2)->default(0);
            $table->integer('tenure_days')->default(0);
            $table->integer('total_payments')->default(0);
            $table->integer('late_payments')->default(0);
            $table->integer('support_tickets')->default(0);
            $table->integer('package_changes')->default(0);
            $table->integer('suspensions')->default(0);
            $table->decimal('avg_payment_delay', 8, 2)->default(0);
            $table->decimal('churn_probability', 5, 4)->default(0);
            $table->string('risk_segment')->nullable(); // low, medium, high
            $table->string('value_segment')->nullable(); // bronze, silver, gold, platinum
            $table->json('behavior_features')->nullable();
            $table->timestamp('last_calculated_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->index(['created_by', 'churn_probability']);
            $table->index(['created_by', 'value_segment']);
        });

        // Training Data Queue
        Schema::create('ai_training_queue', function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->json('training_data');
            $table->boolean('processed')->default(false);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->index(['model_type', 'processed', 'created_by']); 
        });

        // Dashboard Widgets Configuration
        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('widget_type');
            $table->string('title');
            $table->integer('position')->default(0);
            $table->integer('width')->default(6); // Grid columns (1-12)
            $table->integer('height')->default(300);
            $table->json('config')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_widgets');
        Schema::dropIfExists('ai_training_queue');
        Schema::dropIfExists('customer_analytics');
        Schema::dropIfExists('revenue_analytics');
        Schema::dropIfExists('ai_predictions');
        Schema::dropIfExists('ai_models');
    }
};