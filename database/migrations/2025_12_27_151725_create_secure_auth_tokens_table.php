<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secure_auth_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Token identifiers (hashed, never store plain)
            $table->string('token_hash', 64)->unique();
            $table->string('refresh_token_hash', 64)->unique()->nullable();
            
            // Security context
            $table->string('ip_address', 45);
            $table->string('user_agent_hash', 64);
            $table->string('device_fingerprint', 64)->nullable();
            $table->string('intended_url', 500)->nullable();
            
            // Token metadata
            $table->enum('type', ['access', 'refresh'])->default('access');
            $table->timestamp('expires_at');
            $table->timestamp('refresh_expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            
            // Audit
            $table->string('created_from_ip', 45);
            $table->string('used_from_ip', 45)->nullable();
            $table->unsignedInteger('use_count')->default(0);
            $table->timestamps();
            
            // Indexes for fast lookups
            $table->index(['token_hash', 'expires_at', 'revoked_at']);
            $table->index(['refresh_token_hash', 'refresh_expires_at']);
            $table->index(['user_id', 'created_at']);
        });
        
        // Token audit log for security monitoring
        Schema::create('auth_token_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('token_hash', 64)->nullable();
            $table->enum('action', [
                'token_created',
                'token_used',
                'token_refreshed',
                'token_revoked',
                'token_expired',
                'invalid_token_attempt',
                'ip_mismatch',
                'device_mismatch',
                'replay_attack_detected',
                'rate_limit_exceeded'
            ]);
            $table->string('ip_address', 45);
            $table->string('user_agent', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');
            
            $table->index(['user_id', 'action', 'created_at']);
            $table->index(['ip_address', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_token_audit_logs');
        Schema::dropIfExists('secure_auth_tokens');
    }
};
