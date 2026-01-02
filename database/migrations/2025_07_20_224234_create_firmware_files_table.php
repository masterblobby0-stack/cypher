<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFirmwareFilesTable extends Migration
{
    public function up(): void
    {
        Schema::create('firmware_files', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->string('oui')->nullable();
            $table->string('product_class')->nullable();
            $table->string('version')->nullable();
            $table->string('path'); // store file path
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firmware_files');
    }
}
