<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_data_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedBigInteger('upload_bytes')->default(0);
            $table->unsignedBigInteger('download_bytes')->default(0);
            $table->unsignedBigInteger('total_bytes')->default(0);
            $table->unsignedBigInteger('limit_bytes')->default(0);
            $table->dateTime('cycle_start');
            $table->dateTime('cycle_end');
            $table->string('last_session_id')->nullable();
            $table->dateTime('last_updated')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->index(['customer_id', 'cycle_start', 'cycle_end']);
            $table->index('created_by'); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_data_usage');
    }
};