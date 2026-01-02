<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_board_dismissals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('notice_board_id');
            $table->timestamps();
            
            $table->unique(['user_id', 'notice_board_id']);
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('notice_board_id')->references('id')->on('notice_boards')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_board_dismissals');
    }
};