<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('text'); // text, number, select, etc.
            $table->string('module'); // invoice, customer, etc.
            $table->text('options')->nullable(); // For select fields
            $table->boolean('is_required')->default(false);
            $table->integer('order')->default(0);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->index(['created_by', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_fields');
    }
};