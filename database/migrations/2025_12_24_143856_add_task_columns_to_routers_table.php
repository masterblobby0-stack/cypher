<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->uuid('device_id')->nullable()->unique()->after('id');
            $table->string('auth_key', 64)->nullable()->after('device_id');
            $table->string('router_arch')->nullable()->after('api_port');
            $table->string('router_version')->nullable()->after('router_arch');
            $table->string('router_board')->nullable()->after('router_version');
            $table->string('router_platform')->nullable()->after('router_board');
            $table->timestamp('last_seen')->nullable()->after('router_platform');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn([
                'device_id',
                'auth_key',
                'router_arch',
                'router_version',
                'router_board',
                'router_platform',
                'last_seen'
            ]);
        });
    }
};
