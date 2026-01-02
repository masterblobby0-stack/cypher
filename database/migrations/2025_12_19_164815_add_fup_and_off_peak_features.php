<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add FUP fields to packages table
        Schema::table('packages', function (Blueprint $table) {
            if (!Schema::hasColumn('packages', 'fup_limit_status')) {
                $table->boolean('fup_limit_status')->default(0)->after('data_unit');
            }
            if (!Schema::hasColumn('packages', 'fup_limit')) {
                $table->decimal('fup_limit', 10, 2)->nullable()->after('fup_limit_status');
            }
            if (!Schema::hasColumn('packages', 'fup_unit')) {
                $table->string('fup_unit', 10)->nullable()->after('fup_limit');
            }
            if (!Schema::hasColumn('packages', 'fup_down_speed')) {
                $table->integer('fup_down_speed')->nullable()->after('fup_unit');
            }
            if (!Schema::hasColumn('packages', 'fup_down_unit')) {
                $table->string('fup_down_unit', 5)->nullable()->after('fup_down_speed');
            }
            if (!Schema::hasColumn('packages', 'fup_up_speed')) {
                $table->integer('fup_up_speed')->nullable()->after('fup_down_unit');
            }
            if (!Schema::hasColumn('packages', 'fup_up_unit')) {
                $table->string('fup_up_unit', 5)->nullable()->after('fup_up_speed');
            }
        });

        // Create off-peak settings table
        Schema::create('off_peak_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->boolean('is_enabled')->default(0);
            $table->time('start_time')->default('22:00:00');
            $table->time('end_time')->default('06:00:00');
            $table->enum('boost_type', ['unlimited', 'double', 'custom'])->default('double');
            $table->integer('custom_multiplier')->nullable();
            $table->json('days_active')->nullable();
            $table->boolean('apply_to_all_packages')->default(1);
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });

        // Create package-specific off-peak rules
        Schema::create('off_peak_package_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('package_id');
            $table->unsignedBigInteger('created_by');
            $table->boolean('is_enabled')->default(1);
            $table->enum('boost_type', ['unlimited', 'double', 'custom', 'specific'])->default('double');
            $table->integer('custom_multiplier')->nullable();
            $table->integer('off_peak_down_speed')->nullable();
            $table->string('off_peak_down_unit', 5)->nullable();
            $table->integer('off_peak_up_speed')->nullable();
            $table->string('off_peak_up_unit', 5)->nullable();
            $table->timestamps();

            $table->foreign('package_id')->references('id')->on('packages')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });

        // Add FUP tracking to customers
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'fup_triggered')) {
                $table->boolean('fup_triggered')->default(0)->after('data_exhausted_at');
            }
            if (!Schema::hasColumn('customers', 'fup_triggered_at')) {
                $table->timestamp('fup_triggered_at')->nullable()->after('fup_triggered');
            }
            if (!Schema::hasColumn('customers', 'current_speed_mode')) {
                $table->enum('current_speed_mode', ['normal', 'fup', 'off_peak'])->default('normal')->after('fup_triggered_at');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('off_peak_package_rules');
        Schema::dropIfExists('off_peak_settings');

        Schema::table('packages', function (Blueprint $table) {
            $columns = ['fup_limit_status', 'fup_limit', 'fup_unit', 'fup_down_speed', 'fup_down_unit', 'fup_up_speed', 'fup_up_unit'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('packages', $column)) {
                    $table->dropColumn($column); 
                }
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            $columns = ['fup_triggered', 'fup_triggered_at', 'current_speed_mode'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('customers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};