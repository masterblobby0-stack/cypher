<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // =============================================
        // 1. ADD SECURITY COLUMNS TO USERS TABLE
        // =============================================
        $userColumns = [
            'google_id' => "VARCHAR(255) NULL",
            'last_login_ip' => "VARCHAR(45) NULL",
            'last_activity_at' => "TIMESTAMP NULL",
            'last_activity_ip' => "VARCHAR(45) NULL",
            'failed_login_attempts' => "TINYINT UNSIGNED DEFAULT 0",
            'locked_until' => "TIMESTAMP NULL",
            'current_session_id' => "VARCHAR(255) NULL",
            'password_changed_at' => "TIMESTAMP NULL",
            'must_change_password' => "TINYINT(1) DEFAULT 0",
            'is_suspended' => "TINYINT(1) DEFAULT 0",
            'suspended_at' => "TIMESTAMP NULL",
            'suspended_reason' => "VARCHAR(255) NULL",
        ];

        foreach ($userColumns as $column => $definition) {
            if (!Schema::hasColumn('users', $column)) {
                DB::statement("ALTER TABLE `users` ADD COLUMN `{$column}` {$definition}");
            }
        }

        // =============================================
        // 2. CREATE OR UPDATE USER_SESSIONS TABLE
        // =============================================
        if (!Schema::hasTable('user_sessions')) {
            Schema::create('user_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('session_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('device_type', 20)->nullable();
                $table->string('device_name', 100)->nullable();
                $table->string('browser', 50)->nullable();
                $table->string('browser_version', 20)->nullable();
                $table->string('platform', 50)->nullable();
                $table->string('platform_version', 20)->nullable();
                $table->string('country', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->boolean('is_current')->default(false);
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamp('login_at')->nullable();
                $table->timestamp('logout_at')->nullable();
                
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        // =============================================
        // 3. UPDATE LOGIN_HISTORIES TABLE
        // =============================================
        if (Schema::hasTable('login_histories')) {
            $loginColumns = [
                'user_id' => "BIGINT UNSIGNED NULL",
                'email' => "VARCHAR(255) NULL",
                'ip_address' => "VARCHAR(45) NULL",
                'user_agent' => "TEXT NULL",
                'device_type' => "VARCHAR(20) NULL",
                'browser' => "VARCHAR(50) NULL",
                'platform' => "VARCHAR(50) NULL",
                'country' => "VARCHAR(100) NULL",
                'city' => "VARCHAR(100) NULL",
                'status' => "VARCHAR(20) DEFAULT 'failed'",
                'failure_reason' => "VARCHAR(255) NULL",
            ];

            foreach ($loginColumns as $column => $definition) {
                if (!Schema::hasColumn('login_histories', $column)) {
                    DB::statement("ALTER TABLE `login_histories` ADD COLUMN `{$column}` {$definition}");
                }
            }
        } else {
            Schema::create('login_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('email')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('device_type', 20)->nullable();
                $table->string('browser', 50)->nullable();
                $table->string('platform', 50)->nullable();
                $table->string('country', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('status', 20)->default('failed');
                $table->string('failure_reason')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        // =============================================
        // 4. CREATE PASSWORD_HISTORIES TABLE
        // =============================================
        if (!Schema::hasTable('password_histories')) {
            Schema::create('password_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('password');
                $table->timestamp('created_at')->nullable();
                
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        $columns = [
            'google_id', 'last_login_ip', 'last_activity_at', 'last_activity_ip',
            'failed_login_attempts', 'locked_until', 'current_session_id',
            'password_changed_at', 'must_change_password',
            'is_suspended', 'suspended_at', 'suspended_reason'
        ];

        Schema::table('users', function (Blueprint $table) use ($columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('password_histories');
    }
};
