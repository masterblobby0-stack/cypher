<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --emerald: #10b981;
            --emerald-light: #d1fae5;
            --amber: #f59e0b;
            --amber-light: #fef3c7;
            --red: #ef4444;
            --red-light: #fee2e2;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
        }
        
        body {
            font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: var(--gray-700);
            background: #fff;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 32px;
        }
        
        /* Header */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .company-logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 20px;
        }
        
        .company-info h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 2px;
        }
        
        .company-info p {
            color: var(--gray-500);
            font-size: 11px;
        }
        
        .invoice-meta {
            text-align: right;
        }
        
        .invoice-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--gray-400);
            margin-bottom: 4px;
        }
        
        .invoice-number-display {
            font-size: 18px;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 8px;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        
        .status-paid {
            background: var(--emerald-light);
            color: #065f46;
        }
        .status-paid::before { background: var(--emerald); }
        
        .status-pending {
            background: var(--amber-light);
            color: #92400e;
        }
        .status-pending::before { background: var(--amber); }
        
        .status-overdue {
            background: var(--red-light);
            color: #991b1b;
        }
        .status-overdue::before { background: var(--red); }
        
        .status-cancelled {
            background: var(--gray-100);
            color: var(--gray-500);
        }
        .status-cancelled::before { background: var(--gray-400); }
        
        .status-draft {
            background: var(--gray-100);
            color: var(--gray-600);
        }
        .status-draft::before { background: var(--gray-400); }
        
        /* Info Cards */
        .info-grid {
            display: flex;
            gap: 16px;
            margin-bottom: 32px;
        }
        
        .info-card {
            flex: 1;
            padding: 16px;
            background: var(--gray-50);
            border-radius: 10px;
            border: 1px solid var(--gray-100);
        }
        
        .info-card h3 {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--gray-400);
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .info-card .name {
            font-size: 15px;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 4px;
        }
        
        .info-card p {
            font-size: 12px;
            color: var(--gray-500);
            margin-bottom: 2px;
        }
        
        .info-card.right-align {
            text-align: right;
        }
        
        .info-value {
            font-weight: 500;
            color: var(--gray-700);
        }
        
        /* Billing Period Highlight */
        .billing-period {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            background: rgba(99, 102, 241, 0.08);
            border-radius: 6px;
            font-size: 11px;
            color: var(--primary-dark);
            margin-top: 8px;
        }
        
        /* Table */
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }
        
        .invoice-table th {
            background: var(--gray-50);
            padding: 12px 16px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--gray-500);
            font-weight: 600;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .invoice-table th:last-child {
            text-align: right;
        }
        
        .invoice-table td {
            padding: 16px;
            border-bottom: 1px solid var(--gray-100);
            vertical-align: top;
        }
        
        .invoice-table tr:last-child td {
            border-bottom: none;
        }
        
        .invoice-table td:last-child {
            text-align: right;
            font-weight: 600;
            color: var(--gray-900);
        }
        
        .item-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            margin-right: 12px;
            font-size: 14px;
        }
        
        .icon-blue { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .icon-green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .icon-purple { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        
        .item-row {
            display: flex;
            align-items: flex-start;
        }
        
        .item-content {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            color: var(--gray-900);
            font-size: 13px;
            margin-bottom: 2px;
        }
        
        .item-description {
            font-size: 11px;
            color: var(--gray-500);
        }
        
        .item-details {
            font-size: 12px;
            color: var(--gray-600);
        }
        
        .item-note {
            font-size: 10px;
            color: var(--amber);
            margin-top: 4px;
        }
        
        /* Totals */
        .invoice-totals {
            margin-left: auto;
            width: 280px;
            background: var(--gray-50);
            border-radius: 10px;
            padding: 16px;
            border: 1px solid var(--gray-100);
        }
        
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 13px;
        }
        
        .totals-row span:first-child {
            color: var(--gray-500);
        }
        
        .totals-row span:last-child {
            font-weight: 500;
            color: var(--gray-700);
        }
        
        .totals-divider {
            height: 1px;
            background: var(--gray-200);
            margin: 8px 0;
        }
        
        .totals-row.total {
            padding-top: 12px;
        }
        
        .totals-row.total span:first-child {
            font-weight: 600;
            color: var(--gray-900);
            font-size: 14px;
        }
        
        .totals-row.total span:last-child {
            font-weight: 700;
            color: var(--primary-dark);
            font-size: 18px;
        }
        
        .totals-row.paid span:last-child {
            color: var(--emerald);
        }
        
        .totals-row.balance span:first-child {
            font-weight: 600;
            color: var(--gray-900);
        }
        
        .totals-row.balance span:last-child {
            font-weight: 700;
            color: var(--red);
            font-size: 16px;
        }
        
        /* Payment Success */
        .payment-success {
            margin-top: 24px;
            padding: 16px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(16, 185, 129, 0.04) 100%);
            border-radius: 10px;
            border: 1px solid rgba(16, 185, 129, 0.2);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .payment-icon {
            width: 40px;
            height: 40px;
            background: var(--emerald);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .payment-success h4 {
            color: #065f46;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .payment-success p {
            color: #047857;
            font-size: 11px;
        }
        
        /* Pricing Info */
        .pricing-info {
            margin-top: 32px;
            padding: 16px;
            background: var(--gray-50);
            border-radius: 10px;
            border: 1px solid var(--gray-100);
        }
        
        .pricing-info h4 {
            font-size: 12px;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .pricing-grid {
            display: flex;
            gap: 12px;
        }
        
        .pricing-item {
            flex: 1;
            padding: 12px;
            background: white;
            border-radius: 8px;
            border: 1px solid var(--gray-200);
        }
        
        .pricing-item h5 {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--gray-400);
            margin-bottom: 6px;
            font-weight: 600;
        }
        
        .pricing-item p {
            font-size: 11px;
            color: var(--gray-600);
            line-height: 1.6;
        }
        
        /* Footer */
        .invoice-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid var(--gray-200);
            text-align: center;
        }
        
        .footer-thanks {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 4px;
        }
        
        .footer-contact {
            font-size: 11px;
            color: var(--gray-500);
            margin-bottom: 12px;
        }
        
        .footer-generated {
            font-size: 10px;
            color: var(--gray-400);
        }
        
        /* Action Buttons */
        .action-buttons {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 8px;
            z-index: 100;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.15s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(99, 102, 241, 0.25);
        }
        
        .btn-secondary {
            background: white;
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }
        
        .btn-secondary:hover {
            background: var(--gray-50);
            border-color: var(--gray-300);
        }
        
        /* Print Styles */
        @media print {
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            
            .invoice-container {
                padding: 16px;
            }
            
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <!-- Action Buttons (hidden on print) -->
    <div class="action-buttons no-print">
        <a href="{{ route('invoices.show', encrypt($invoice->id)) }}" class="btn btn-secondary">
            ? Back
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            ?? Print
        </button>
    </div>

    <div class="invoice-container">
        <!-- Header -->
        <div class="invoice-header">
            <div class="company-logo">
                <div class="logo-icon">R</div>
                <div class="company-info">
                    <h1>RadiaxISP</h1>
                    <p>ISP Billing & Management</p>
                    <p>support@radiaxisp.com</p>
                </div>
            </div>
            <div class="invoice-meta">
                <p class="invoice-label">Invoice</p>
                <p class="invoice-number-display">{{ $invoice->invoice_number }}</p>
                @php
                    $statusClass = match($invoice->status) {
                        'paid' => 'status-paid',
                        'pending' => 'status-pending',
                        'overdue' => 'status-overdue',
                        'cancelled' => 'status-cancelled',
                        'draft' => 'status-draft',
                        default => 'status-pending'
                    };
                @endphp
                <span class="status-badge {{ $statusClass }}">
                    {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}
                </span>
            </div>
        </div>

        <!-- Info Cards -->
        <div class="info-grid">
            <div class="info-card">
                <h3>Bill To</h3>
                <p class="name">{{ $invoice->company->name ?? 'N/A' }}</p>
                <p>{{ $invoice->company->email ?? '' }}</p>
                <p>ID: <span class="info-value">{{ $invoice->company->company_id ?? 'N/A' }}</span></p>
            </div>
            <div class="info-card right-align">
                <h3>Invoice Details</h3>
                <p>Issue Date: <span class="info-value">{{ $invoice->created_at->format('M d, Y') }}</span></p>
                <p>Due Date: <span class="info-value" style="{{ $invoice->isOverdue() ? 'color: var(--red); font-weight: 600;' : '' }}">{{ $invoice->due_date->format('M d, Y') }}</span></p>
                <p>Plan: <span class="info-value">{{ $invoice->plan->name ?? 'N/A' }}</span></p>
                <div class="billing-period">
                    ?? {{ $invoice->billing_period_start->format('M d') }} - {{ $invoice->billing_period_end->format('M d, Y') }} (30 days)
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <table class="invoice-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Description</th>
                    <th style="width: 30%;">Details</th>
                    <th style="width: 20%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @if($invoice->fixed_amount > 0)
                <tr>
                    <td>
                        <div class="item-row">
                            <span class="item-icon icon-blue">??</span>
                            <div class="item-content">
                                <div class="item-name">Fixed Monthly Fee</div>
                                <div class="item-description">{{ $invoice->plan->name ?? 'Subscription' }} - Flat rate</div>
                            </div>
                        </div>
                    </td>
                    <td class="item-details">Per 30-day billing cycle</td>
                    <td>KSH {{ number_format($invoice->fixed_amount, 2) }}</td>
                </tr>
                @endif

                @if($invoice->pppoe_amount > 0 || $invoice->pppoe_client_count > 0)
                <tr>
                    <td>
                        <div class="item-row">
                            <span class="item-icon icon-green">??</span>
                            <div class="item-content">
                                <div class="item-name">PPPoE Client Charges</div>
                                <div class="item-description">Active subscribers during period</div>
                            </div>
                        </div>
                    </td>
                    <td class="item-details">
                        {{ number_format($invoice->pppoe_client_count) }} clients
                        @if($invoice->breakdown && isset($invoice->breakdown['pppoe']))
                            <br><span style="font-size: 10px; color: var(--gray-400);">{{ $invoice->breakdown['pppoe']['calculation'] ?? '' }}</span>
                        @endif
                    </td>
                    <td>KSH {{ number_format($invoice->pppoe_amount, 2) }}</td>
                </tr>
                @endif

                @if($invoice->hotspot_amount > 0 || $invoice->hotspot_sales > 0)
                <tr>
                    <td>
                        <div class="item-row">
                            <span class="item-icon icon-purple">??</span>
                            <div class="item-content">
                                <div class="item-name">Hotspot Commission</div>
                                <div class="item-description">{{ $invoice->hotspot_percentage }}% on voucher sales</div>
                            </div>
                        </div>
                    </td>
                    <td class="item-details">
                        Sales: KSH {{ number_format($invoice->hotspot_sales, 2) }}<br>
                        <span style="font-size: 10px; color: var(--gray-400);">
                            Commission: KSH {{ number_format($invoice->hotspot_commission, 2) }}
                        </span>
                        @if($invoice->hotspot_commission < $invoice->hotspot_minimum && $invoice->hotspot_sales > 0)
                            <p class="item-note">Min KSH {{ number_format($invoice->hotspot_minimum) }} applied</p>
                        @endif
                    </td>
                    <td>KSH {{ number_format($invoice->hotspot_amount, 2) }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        <!-- Totals -->
        <div class="invoice-totals">
            <div class="totals-row">
                <span>Subtotal</span>
                <span>KSH {{ number_format($invoice->subtotal, 2) }}</span>
            </div>
            @if($invoice->tax > 0)
            <div class="totals-row">
                <span>Tax</span>
                <span>KSH {{ number_format($invoice->tax, 2) }}</span>
            </div>
            @endif
            <div class="totals-divider"></div>
            <div class="totals-row total">
                <span>Total</span>
                <span>KSH {{ number_format($invoice->total_amount, 2) }}</span>
            </div>
            @if($invoice->amount_paid > 0)
            <div class="totals-row paid">
                <span>Paid</span>
                <span>- KSH {{ number_format($invoice->amount_paid, 2) }}</span>
            </div>
            @endif
            @if($invoice->balance > 0)
            <div class="totals-divider"></div>
            <div class="totals-row balance">
                <span>Balance Due</span>
                <span>KSH {{ number_format($invoice->balance, 2) }}</span>
            </div>
            @endif
        </div>

        <!-- Payment Success -->
        @if($invoice->status === 'paid')
        <div class="payment-success">
            <div class="payment-icon">?</div>
            <div>
                <h4>Payment Received</h4>
                <p>
                    Paid on {{ $invoice->paid_date ? $invoice->paid_date->format('F d, Y') : 'N/A' }}
                    via {{ ucfirst($invoice->payment_method ?? 'N/A') }}
                    @if($invoice->payment_reference)
                        • Ref: {{ $invoice->payment_reference }}
                    @endif
                </p>
            </div>
        </div>
        @endif

        <!-- Pricing Info -->
        <div class="pricing-info">
            <h4>?? Pricing Information</h4>
            <div class="pricing-grid">
                <div class="pricing-item">
                    <h5>PPPoE Rates</h5>
                    <p>
                        0-100 clients: KSH 23/client<br>
                        100+ clients: KSH 20/client
                    </p>
                </div>
                <div class="pricing-item">
                    <h5>Hotspot</h5>
                    <p>
                        {{ $invoice->hotspot_percentage }}% commission<br>
                        Min: KSH 500 (if sales > 0)
                    </p>
                </div>
                <div class="pricing-item">
                    <h5>Billing Cycle</h5>
                    <p>
                        30 days<br>
                        Auto-generated invoices
                    </p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="invoice-footer">
            <p class="footer-thanks">Thank you for your business!</p>
            <p class="footer-contact">Questions? Contact support@radiaxisp.com</p>
            <p class="footer-generated">Generated on {{ now()->format('F d, Y \a\t H:i') }}</p>
        </div>
    </div>
</body>
</html>