<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update plans table
        Schema::table('plans', function (Blueprint $table) {
            // Add new pricing tier fields if they don't exist
            if (!Schema::hasColumn('plans', 'pppoe_rate_tier3')) {
                $table->decimal('pppoe_rate_tier3', 10, 2)->nullable()->after('pppoe_rate_tier2');
            }
            if (!Schema::hasColumn('plans', 'pppoe_tier2_limit')) {
                $table->integer('pppoe_tier2_limit')->nullable()->default(500)->after('pppoe_tier1_limit');
            }
            
            // Add trial and invoice settings
            if (!Schema::hasColumn('plans', 'initial_fee')) {
                $table->decimal('initial_fee', 10, 2)->default(0)->after('price');
            }
            if (!Schema::hasColumn('plans', 'trial_days')) {
                $table->integer('trial_days')->default(7)->after('initial_fee');
            }
            if (!Schema::hasColumn('plans', 'max_unpaid_invoices')) {
                $table->integer('max_unpaid_invoices')->default(3)->after('trial_days');
            }
            if (!Schema::hasColumn('plans', 'grace_period_days')) {
                $table->integer('grace_period_days')->default(7)->after('max_unpaid_invoices');
            }
        });

        // Update users table for company status management
        Schema::table('users', function (Blueprint $table) {
            // Company status
            if (!Schema::hasColumn('users', 'company_status')) {
                $table->enum('company_status', ['active', 'suspended', 'deactivated', 'trial'])->default('trial')->after('type');
            }
            if (!Schema::hasColumn('users', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('company_status');
            }
            if (!Schema::hasColumn('users', 'activated_at')) {
                $table->timestamp('activated_at')->nullable()->after('trial_ends_at');
            }
            if (!Schema::hasColumn('users', 'deactivated_at')) {
                $table->timestamp('deactivated_at')->nullable()->after('activated_at');
            }
            if (!Schema::hasColumn('users', 'deactivation_reason')) {
                $table->string('deactivation_reason')->nullable()->after('deactivated_at');
            }
            
            // Invoice tracking
            if (!Schema::hasColumn('users', 'total_invoices_generated')) {
                $table->integer('total_invoices_generated')->default(0)->after('deactivation_reason');
            }
            if (!Schema::hasColumn('users', 'unpaid_invoices_count')) {
                $table->integer('unpaid_invoices_count')->default(0)->after('total_invoices_generated');
            }
            if (!Schema::hasColumn('users', 'total_outstanding_balance')) {
                $table->decimal('total_outstanding_balance', 12, 2)->default(0)->after('unpaid_invoices_count');
            }
            
            // Billing cycle tracking
            if (!Schema::hasColumn('users', 'current_billing_start')) {
                $table->date('current_billing_start')->nullable()->after('total_outstanding_balance');
            }
            if (!Schema::hasColumn('users', 'current_billing_end')) {
                $table->date('current_billing_end')->nullable()->after('current_billing_start');
            }
            if (!Schema::hasColumn('users', 'next_invoice_date')) {
                $table->date('next_invoice_date')->nullable()->after('current_billing_end');
            }
            
            // Initial invoice settings
            if (!Schema::hasColumn('users', 'initial_invoice_generated')) {
                $table->boolean('initial_invoice_generated')->default(false)->after('next_invoice_date');
            }
            if (!Schema::hasColumn('users', 'initial_setup_fee')) {
                $table->decimal('initial_setup_fee', 10, 2)->default(0)->after('initial_invoice_generated');
            }
        });

        // Create company_status_logs table for audit trail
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

        // Create plan_invoices table if it doesn't exist
        if (!Schema::hasTable('plan_invoices')) {
            Schema::create('plan_invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('plan_id')->nullable()->constrained('plans')->onDelete('set null');
                $table->string('invoice_number')->unique();
                $table->enum('invoice_type', ['initial', 'recurring', 'custom', 'adjustment'])->default('recurring');
                $table->boolean('is_custom')->default(false);
                $table->text('custom_description')->nullable();
                $table->json('custom_items')->nullable();
                $table->date('billing_period_start');
                $table->date('billing_period_end');
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->decimal('amount_paid', 12, 2)->default(0);
                $table->decimal('balance', 12, 2)->default(0);
                $table->enum('status', ['pending', 'paid', 'partial', 'overdue', 'cancelled'])->default('pending');
                $table->date('due_date');
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('breakdown')->nullable();
                $table->integer('reminder_count')->default(0);
                $table->timestamp('last_reminder_at')->nullable();
                $table->timestamps();
                
                $table->index('company_id');
                $table->index('plan_id');
                $table->index('status');
                $table->index('due_date');
                $table->index('invoice_type');
                $table->index('created_at');
            });
        } else {
            // Update existing plan_invoices table
            Schema::table('plan_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('plan_invoices', 'invoice_type')) {
                    $table->enum('invoice_type', ['initial', 'recurring', 'custom', 'adjustment'])->default('recurring')->after('status');
                }
                if (!Schema::hasColumn('plan_invoices', 'is_custom')) {
                    $table->boolean('is_custom')->default(false)->after('invoice_type');
                }
                if (!Schema::hasColumn('plan_invoices', 'custom_description')) {
                    $table->text('custom_description')->nullable()->after('is_custom');
                }
                if (!Schema::hasColumn('plan_invoices', 'custom_items')) {
                    $table->json('custom_items')->nullable()->after('custom_description');
                }
                if (!Schema::hasColumn('plan_invoices', 'reminder_count')) {
                    $table->integer('reminder_count')->default(0)->after('breakdown');
                }
                if (!Schema::hasColumn('plan_invoices', 'last_reminder_at')) {
                    $table->timestamp('last_reminder_at')->nullable()->after('reminder_count');
                }
            });
        }

        // Create invoice_payments table if it doesn't exist
        if (!Schema::hasTable('invoice_payments')) {
            Schema::create('invoice_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('plan_invoices')->onDelete('cascade');
                $table->decimal('amount', 12, 2);
                $table->string('payment_method')->default('mpesa');
                $table->string('transaction_id')->nullable();
                $table->string('phone_number')->nullable();
                $table->string('mpesa_receipt')->nullable();
                $table->json('payment_data')->nullable();
                $table->timestamp('paid_at');
                $table->timestamps();
                
                $table->index('invoice_id');
                $table->index('transaction_id');
                $table->index('paid_at');
            });
        }

        // Set existing companies to 'active' status if they have a plan
        \DB::table('users')
            ->where('type', 'company')
            ->whereNotNull('plan')
            ->where('plan', '>', 0)
            ->update([
                'company_status' => 'active',
                'activated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop new tables
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('plan_invoices');
        Schema::dropIfExists('company_status_logs');

        // Remove columns from plans table
        Schema::table('plans', function (Blueprint $table) {
            $columns = ['pppoe_rate_tier3', 'pppoe_tier2_limit', 'initial_fee', 'max_unpaid_invoices', 'grace_period_days'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        // Remove columns from users table
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'company_status', 'trial_ends_at', 'activated_at', 'deactivated_at',
                'deactivation_reason', 'total_invoices_generated', 'unpaid_invoices_count',
                'total_outstanding_balance', 'current_billing_start', 'current_billing_end',
                'next_invoice_date', 'initial_invoice_generated', 'initial_setup_fee'
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};