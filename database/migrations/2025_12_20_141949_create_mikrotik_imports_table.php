<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mikrotik_imports', function (Blueprint $table) {
            $table->id();
            $table->string('batch_id')->index();
            $table->integer('router_id')->nullable();
            $table->string('name');
            $table->string('password')->nullable();
            $table->string('profile')->nullable();
            $table->string('service')->default('PPPoE');
            $table->string('caller_id')->nullable();
            $table->string('remote_address')->nullable();
            $table->string('local_address')->nullable();
            $table->string('comment')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamp('last_logged_out')->nullable();
            $table->integer('package_id')->nullable();
            $table->timestamp('expiry')->nullable();
            $table->enum('status', ['pending', 'imported', 'skipped', 'error'])->default('pending');
            $table->text('error_message')->nullable();
            $table->boolean('selected')->default(true);
            $table->integer('created_by');
            $table->timestamps();
            
            $table->index(['batch_id', 'status']);
            $table->index(['created_by', 'batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_imports');
    }
};