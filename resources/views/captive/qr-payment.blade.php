<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pay for Device - {{ $company?->name ?? 'WiFi' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: {{ $branding->primary_color ?? '#f97316' }};
            --secondary-color: {{ $branding->secondary_color ?? '#ea580c' }};
            --text-color: {{ $branding->text_color ?? '#1e293b' }};
            --text-muted: {{ $branding->text_muted_color ?? '#64748b' }};
            --bg-color: {{ $branding->background_color ?? '#f8fafc' }};
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #ffffff 0%, var(--bg-color) 100%);
            padding: 16px;
            padding-bottom: 32px;
        }
        
        .container {
            max-width: 440px;
            margin: 0 auto;
        }
        
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 4px 32px rgba(0, 0, 0, 0.08);
            margin-bottom: 16px;
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        
        .device-icon {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            box-shadow: 0 8px 24px rgba(249, 115, 22, 0.3);
        }
        
        .device-icon i {
            color: white;
            font-size: 32px;
        }
        
        .header h1 {
            color: var(--text-color);
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .header p {
            color: var(--text-muted);
            font-size: 14px;
            line-height: 1.5;
        }
        
        .device-info {
            background: linear-gradient(135deg, {{ $branding->primary_color ?? '#f97316' }}08, {{ $branding->primary_color ?? '#f97316' }}15);
            border: 1px solid {{ $branding->primary_color ?? '#f97316' }}25;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 24px;
        }
        
        .device-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
        }
        
        .device-info-row:not(:last-child) {
            border-bottom: 1px solid {{ $branding->primary_color ?? '#f97316' }}15;
        }
        
        .device-info-label {
            color: var(--text-muted);
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .device-info-label i {
            color: var(--primary-color);
            width: 16px;
        }
        
        .device-info-value {
            color: var(--text-color);
            font-weight: 600;
            font-size: 14px;
        }
        
        .section-title {
            color: var(--text-color);
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i {
            color: var(--primary-color);
            font-size: 16px;
        }
        
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .package {
            background: #fff;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }
        
        .package::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            transform: scaleX(0);
            transition: transform 0.25s ease;
        }
        
        .package:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px {{ $branding->primary_color ?? '#f97316' }}15;
        }
        
        .package:hover::before,
        .package.selected::before {
            transform: scaleX(1);
        }
        
        .package.selected {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, {{ $branding->primary_color ?? '#f97316' }}05, {{ $branding->primary_color ?? '#f97316' }}10);
            box-shadow: 0 8px 24px {{ $branding->primary_color ?? '#f97316' }}20;
        }
        
        .package-check {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 22px;
            height: 22px;
            background: var(--primary-color);
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
        }
        
        .package.selected .package-check {
            display: flex;
        }
        
        .package-check i {
            color: white;
            font-size: 11px;
        }
        
        .package-name {
            color: var(--text-color);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
        }
        
        .package-price {
            color: var(--primary-color);
            font-size: 26px;
            font-weight: 800;
            line-height: 1.1;
        }
        
        .package-price span {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
        }
        
        .package-validity {
            color: var(--text-muted);
            font-size: 11px;
            margin-top: 4px;
            font-weight: 500;
        }
        
        .input-group {
            margin-bottom: 20px;
        }
        
        .input-group label {
            display: block;
            color: var(--text-color);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        
        .input {
            width: 100%;
            padding: 16px 16px 16px 46px;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            color: var(--text-color);
            font-size: 16px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: #fff;
            box-shadow: 0 0 0 4px {{ $branding->primary_color ?? '#f97316' }}15;
        }
        
        .input::placeholder {
            color: #94a3b8;
        }
        
        .btn-pay {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 14px;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 16px {{ $branding->primary_color ?? '#f97316' }}30;
        }
        
        .btn-pay:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px {{ $branding->primary_color ?? '#f97316' }}40;
        }
        
        .btn-pay:active:not(:disabled) {
            transform: scale(0.98);
        }
        
        .btn-pay:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        /* Status View */
        .status-card {
            text-align: center;
            padding: 40px 24px;
        }
        
        .status-icon {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            position: relative;
        }
        
        .status-icon.pending {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
        }
        
        .status-icon.success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
        }
        
        .status-icon.error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
        }
        
        .status-icon i {
            font-size: 40px;
        }
        
        .status-icon.pending i { color: #f59e0b; }
        .status-icon.success i { color: #16a34a; }
        .status-icon.error i { color: #dc2626; }
        
        .status-title {
            color: var(--text-color);
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .status-message {
            color: var(--text-muted);
            font-size: 15px;
            line-height: 1.5;
            margin-bottom: 24px;
        }
        
        .loading-dots {
            display: flex;
            justify-content: center;
            gap: 8px;
        }
        
        .loading-dots span {
            width: 12px;
            height: 12px;
            background: var(--primary-color);
            border-radius: 50%;
            animation: bounce 1.2s infinite;
        }
        
        .loading-dots span:nth-child(2) { animation-delay: 0.1s; }
        .loading-dots span:nth-child(3) { animation-delay: 0.2s; }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); opacity: 0.5; }
            50% { transform: translateY(-12px); opacity: 1; }
        }
        
        .btn-retry {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: #f1f5f9;
            border: none;
            border-radius: 12px;
            color: var(--text-color);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 16px;
            transition: all 0.2s;
        }
        
        .btn-retry:hover {
            background: #e2e8f0;
        }

        /* Animations */
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card { animation: slideIn 0.4s ease; }
        
        /* Responsive */
        @media (max-width: 380px) {
            .packages-grid { grid-template-columns: 1fr; }
            .package { padding: 14px; }
            .package-price { font-size: 24px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Payment Form -->
        <div id="payment-form" class="card">
            <div class="header">
                <div class="device-icon">
                    @if($session->device_type === 'tv')
                        <i class="fas fa-tv"></i>
                    @elseif($session->device_type === 'tablet')
                        <i class="fas fa-tablet-alt"></i>
                    @elseif($session->device_type === 'desktop')
                        <i class="fas fa-desktop"></i>
                    @else
                        <i class="fas fa-laptop"></i>
                    @endif
                </div>
                <h1>Pay for Device</h1>
                <p>Complete payment to connect the {{ ucfirst($session->device_type ?? 'device') }} to internet</p>
            </div>
            
            <div class="device-info">
                <div class="device-info-row">
                    <span class="device-info-label"><i class="fas fa-tv"></i> Device Type</span>
                    <span class="device-info-value">{{ ucfirst($session->device_type ?? 'Device') }}</span>
                </div>
                <div class="device-info-row">
                    <span class="device-info-label"><i class="fas fa-wifi"></i> Network</span>
                    <span class="device-info-value">{{ $company?->name ?? 'WiFi' }}</span>
                </div>
                <div class="device-info-row">
                    <span class="device-info-label"><i class="fas fa-clock"></i> Session Expires</span>
                    <span class="device-info-value" id="session-timer">{{ $session->expires_at->diffForHumans() }}</span>
                </div>
            </div>
            
            <div class="section-title">
                <i class="fas fa-box"></i>
                Select Package
            </div>
            
            <div class="packages-grid">
                @foreach($packages as $package)
                <div class="package" 
                     data-id="{{ $package->id }}"
                     data-name="{{ $package->name_plan }}"
                     data-price="{{ (int)$package->price }}"
                     data-validity="{{ $package->validity }} {{ $package->validity_unit }}">
                    <div class="package-check"><i class="fas fa-check"></i></div>
                    <div class="package-name">{{ $package->name_plan }}</div>
                    <div class="package-price">{{ (int)$package->price }} <span>KES</span></div>
                    <div class="package-validity">{{ $package->validity }} {{ $package->validity_unit }}</div>
                </div>
                @endforeach
            </div>
            
            <div class="input-group">
                <label for="phone">M-Pesa Phone Number</label>
                <div class="input-wrapper">
                    <i class="fas fa-phone"></i>
                    <input type="tel" id="phone" class="input" placeholder="07XXXXXXXX" inputmode="numeric" autocomplete="tel">
                </div>
            </div>
            
            <button id="pay-btn" class="btn-pay" disabled>
                <i class="fas fa-lock"></i>
                <span>Select a package</span>
            </button>
        </div>
        
        <!-- Processing Status -->
        <div id="status-view" class="card status-card" style="display:none;">
            <div class="status-icon pending" id="status-icon">
                <i class="fas fa-mobile-alt" id="status-icon-i"></i>
            </div>
            <h2 class="status-title" id="status-title">Enter M-Pesa PIN</h2>
            <p class="status-message" id="status-message">Check your phone and enter your M-Pesa PIN to complete the payment</p>
            <div class="loading-dots" id="loading-dots">
                <span></span><span></span><span></span>
            </div>
            <button class="btn-retry" id="retry-btn" style="display:none;" onclick="showPaymentForm()">
                <i class="fas fa-redo"></i> Try Again
            </button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const sessionToken = "{{ $session->session_token }}";
        let selectedPackage = null;
        let checkoutRequestID = null;
        let pollingInterval = null;
        let pollAttempts = 0;
        const maxPollAttempts = 24; // 2 minutes (5 second intervals)
        
        // Package selection
        $('.package').click(function() {
            $('.package').removeClass('selected');
            $(this).addClass('selected');
            
            selectedPackage = {
                id: $(this).data('id'),
                name: $(this).data('name'),
                price: $(this).data('price'),
                validity: $(this).data('validity')
            };
            
            $('#pay-btn').prop('disabled', false)
                .html('<i class="fas fa-mobile-alt"></i> Pay ' + selectedPackage.price + ' KES with M-Pesa');
        });
        
        // Pre-select package if specified
        @if($session->package_id)
        $('.package[data-id="{{ $session->package_id }}"]').click();
        @endif
        
        // Phone input formatting
        $('#phone').on('input', function() {
            let value = $(this).val().replace(/\D/g, '');
            if (value.length > 10) value = value.substr(0, 10);
            $(this).val(value);
        });
        
        // Pay button click
        $('#pay-btn').click(function() {
            const phone = $('#phone').val().trim();
            
            if (!selectedPackage) {
                alert('Please select a package');
                return;
            }
            
            if (!phone.match(/^0[17]\d{8}$/)) {
                alert('Please enter a valid Safaricom number (07XXXXXXXX or 01XXXXXXXX)');
                $('#phone').focus();
                return;
            }
            
            processPayment(phone);
        });
        
        function processPayment(phone) {
            // Show processing view
            $('#payment-form').hide();
            $('#status-view').show();
            updateStatus('pending', 'Initiating Payment...', 'Connecting to M-Pesa...');
            
            $.ajax({
                url: "{{ route('captive.processQRPayment') }}",
                method: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    session_token: sessionToken,
                    package_id: selectedPackage.id,
                    phone_number: phone
                },
                success: function(response) {
                    if (response.success) {
                        checkoutRequestID = response.checkoutRequestID;
                        updateStatus('pending', 'Enter M-Pesa PIN', 'Check your phone (' + phone.substr(0,4) + '***' + phone.substr(-2) + ') and enter your PIN');
                        startPolling();
                    } else {
                        showError(response.message || 'Failed to initiate payment');
                    }
                },
                error: function(xhr) {
                    let message = 'Connection error. Please check your internet and try again.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    showError(message);
                }
            });
        }
        
        function startPolling() {
            pollAttempts = 0;
            
            if (pollingInterval) clearInterval(pollingInterval);
            
            pollingInterval = setInterval(function() {
                pollAttempts++;
                
                if (pollAttempts > maxPollAttempts) {
                    clearInterval(pollingInterval);
                    showError('Payment verification timed out. If money was deducted, please contact support.');
                    return;
                }
                
                $.ajax({
                    url: "{{ route('captive.queryQRPayment') }}",
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        session_token: sessionToken,
                        checkout_request_id: checkoutRequestID
                    },
                    success: function(response) {
                        if (response.ResultCode === "0" || response.completed) {
                            clearInterval(pollingInterval);
                            showSuccess();
                        } else if (["1", "1032", "1037", "2001"].includes(response.ResultCode)) {
                            clearInterval(pollingInterval);
                            showError(response.message || 'Payment was not completed');
                        }
                        // Otherwise keep polling
                    },
                    error: function() {
                        // Silent fail - continue polling
                    }
                });
            }, 5000);
        }
        
        function updateStatus(type, title, message) {
            const iconClasses = {
                pending: 'fas fa-mobile-alt',
                success: 'fas fa-check-circle',
                error: 'fas fa-times-circle'
            };
            
            $('#status-icon').removeClass('pending success error').addClass(type);
            $('#status-icon-i').attr('class', iconClasses[type] || iconClasses.pending);
            $('#status-title').text(title);
            $('#status-message').text(message);
        }
        
        function showSuccess() {
            updateStatus('success', 'Payment Successful!', 'The device is now connected to the internet. You can close this page.');
            $('#loading-dots').hide();
            $('#retry-btn').hide(); 
            
            // Vibrate if supported
            if (navigator.vibrate) {
                navigator.vibrate([100, 50, 100]);
            }
        }
        
        function showError(message) {
            updateStatus('error', 'Payment Failed', message);
            $('#loading-dots').hide();
            $('#retry-btn').show();
        }
        
        function showPaymentForm() {
            $('#status-view').hide();
            $('#payment-form').show();
            $('#loading-dots').show();
            $('#retry-btn').hide();
        }
    </script>
</body>
</html>