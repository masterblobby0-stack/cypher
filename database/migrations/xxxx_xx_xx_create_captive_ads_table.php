<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('captive_ads', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->enum('type', ['video', 'banner', 'alert', 'text'])->default('banner');
            $table->text('content')->nullable();
            $table->string('media_url')->nullable();
            $table->string('link_url')->nullable();
            $table->enum('alert_type', ['info', 'warning', 'success', 'danger'])->default('info');
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->index(['created_by', 'is_active']);
        });
        
        Schema::create('captive_ad_router', function (Blueprint $table) {
            $table->id();
            $table->foreignId('captive_ad_id')->constrained()->onDelete('cascade');
            $table->foreignId('router_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['captive_ad_id', 'router_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('captive_ad_router');
        Schema::dropIfExists('captive_ads');
    }
};