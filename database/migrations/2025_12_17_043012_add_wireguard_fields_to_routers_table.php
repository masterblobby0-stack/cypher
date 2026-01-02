<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            if (!Schema::hasColumn('routers', 'vpn_type')) {
                $table->string('vpn_type')->nullable();
            }
            if (!Schema::hasColumn('routers', 'subdomain')) {
                $table->string('subdomain')->nullable();
            }
            if (!Schema::hasColumn('routers', 'webfig_url')) {
                $table->string('webfig_url')->nullable();
            }
            if (!Schema::hasColumn('routers', 'winbox_url')) {
                $table->string('winbox_url')->nullable();
            }
            if (!Schema::hasColumn('routers', 'ssh_url')) {
                $table->string('ssh_url')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_public_key')) {
                $table->text('wg_public_key')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_client_private_key')) {
                $table->text('wg_client_private_key')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_server_public_key')) {
                $table->text('wg_server_public_key')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_preshared_key')) {
                $table->text('wg_preshared_key')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_client_address')) {
                $table->string('wg_client_address')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_endpoint')) {
                $table->string('wg_endpoint')->nullable();
            }
            if (!Schema::hasColumn('routers', 'wg_config_content')) {
                $table->text('wg_config_content')->nullable();
            }
            if (!Schema::hasColumn('routers', 'mikrotik_script')) {
                $table->text('mikrotik_script')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Leave empty to prevent accidental data loss
    }
};
