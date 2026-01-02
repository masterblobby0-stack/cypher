<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->enum('pricing_type', ['fixed', 'percentage', 'per_client'])->default('fixed')->after('price');
            $table->decimal('hotspot_percentage', 5, 2)->nullable()->after('pricing_type'); // e.g., 5.00 for 5%
            $table->decimal('pppoe_rate_tier1', 10, 2)->default(23.00)->after('hotspot_percentage'); // 0-100 clients
            $table->decimal('pppoe_rate_tier2', 10, 2)->default(20.00)->after('pppoe_rate_tier1'); // 100+ clients
            $table->integer('pppoe_tier1_limit')->default(100)->after('pppoe_rate_tier2'); // Tier threshold
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'pricing_type',
                'hotspot_percentage',
                'pppoe_rate_tier1',
                'pppoe_rate_tier2',
                'pppoe_tier1_limit'
            ]);
        });
    }
};