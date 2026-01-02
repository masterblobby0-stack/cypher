<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('company_status_logs')) {
            Schema::create('company_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('users')->onDelete('cascade');
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->string('reason')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('changed_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();

                $table->index('company_id');
                $table->index('to_status');
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_status_logs');
    }
};