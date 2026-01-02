<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_board', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->enum('type', ['announcement', 'changelog', 'bug_report', 'resolved', 'maintenance', 'feature'])->default('announcement');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['active', 'archived', 'draft'])->default('active');
            $table->string('version')->nullable(); // For changelog entries
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_dismissible')->default(true);
            $table->boolean('show_on_dashboard')->default(true);
            $table->boolean('superadmin_only')->default(false);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->integer('created_by')->unsigned();
            $table->timestamps();
            
            $table->index(['type', 'status']);
            $table->index(['created_by', 'status']);
        });

        // Track which users have dismissed which notices
        Schema::create('notice_dismissals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('notice_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('dismissed_at');
            
            $table->foreign('notice_id')->references('id')->on('notice_board')->onDelete('cascade');
            $table->unique(['notice_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_dismissals');
        Schema::dropIfExists('notice_board');
    }
};