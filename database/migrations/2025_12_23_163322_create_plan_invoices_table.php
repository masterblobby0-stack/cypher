<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('plan_id');
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            
            // PPPoE charges
            $table->integer('pppoe_client_count')->default(0);
            $table->decimal('pppoe_amount', 10, 2)->default(0);
            
            // Hotspot charges
            $table->decimal('hotspot_sales', 10, 2)->default(0);
            $table->decimal('hotspot_percentage', 5, 2)->default(0);
            $table->decimal('hotspot_commission', 10, 2)->default(0);
            $table->decimal('hotspot_minimum', 10, 2)->default(500); // Minimum 500
            $table->decimal('hotspot_amount', 10, 2)->default(0); // Final hotspot charge (max of commission or minimum)
            
            // Fixed price (if applicable)
            $table->decimal('fixed_amount', 10, 2)->default(0);
            
            // Totals
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            
            // Status
            $table->enum('status', ['draft', 'pending', 'partially_paid', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->date('due_date');
            $table->date('paid_date')->nullable();
            
            // Payment details
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            $table->json('breakdown')->nullable(); // Detailed breakdown JSON
            
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('plan_id')->references('id')->on('plans')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_invoices');
    }
};