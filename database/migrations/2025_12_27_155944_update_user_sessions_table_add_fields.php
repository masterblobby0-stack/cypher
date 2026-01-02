<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Check if table exists, if not create it
        if (!Schema::hasTable('user_sessions')) {
            Schema::create('user_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->string('session_id')->unique();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('device_type', 20)->default('desktop');
                $table->string('device_name')->nullable();
                $table->string('browser')->nullable();
                $table->string('browser_version')->nullable();
                $table->string('platform')->nullable();
                $table->string('platform_version')->nullable();
                $table->string('country')->nullable();
                $table->string('city')->nullable();
                $table->boolean('is_current')->default(false);
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamp('login_at')->nullable();
                $table->timestamp('logout_at')->nullable();
                $table->timestamps();
                
                $table->index(['user_id', 'is_current']);
                $table->index('session_id');
                $table->index('last_activity_at');
            });
        } else {
            Schema::table('user_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('user_sessions', 'is_current')) {
                    $table->boolean('is_current')->default(false)->after('city');
                }
                if (!Schema::hasColumn('user_sessions', 'last_activity_at')) {
                    $table->timestamp('last_activity_at')->nullable()->after('is_current');
                }
                if (!Schema::hasColumn('user_sessions', 'login_at')) {
                    $table->timestamp('login_at')->nullable()->after('last_activity_at');
                }
                if (!Schema::hasColumn('user_sessions', 'logout_at')) {
                    $table->timestamp('logout_at')->nullable()->after('login_at');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sessions');
    }
};
