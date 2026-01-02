{{-- resources/views/payment-portal/index.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pay - {{ $settings['company_name'] ?? 'Internet Service' }}</title>
    
    {{-- Tailwind CSS --}}
    <script src="https://cdn.tailwindcss.com"></script>
    
    {{-- Favicon --}}
    @if(!empty($settings['company_favicon']))
    <link rel="icon" href="{{ asset('storage/' . $settings['company_favicon']) }}">
    @endif
    
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-shadow {
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        .pulse-ring {
            animation: pulse-ring 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(2); opacity: 0; }
        }
    </style>
</head>
<body class="min-h-screen gradient-bg flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        {{-- Main Card --}}
        <div class="bg-white rounded-2xl card-shadow overflow-hidden">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-8 text-center text-white">
                @if(!empty($settings['company_logo']))
                <img src="{{ asset('storage/' . $settings['company_logo']) }}" alt="Logo" class="h-12 mx-auto mb-4">
                @else
                <div class="w-16 h-16 bg-white/20 rounded-full mx-auto mb-4 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                    </svg>
                </div>
                @endif
                <h1 class="text-xl font-bold">{{ $settings['company_name'] ?? 'Internet Service' }}</h1>
                <p class="text-white/80 text-sm mt-1">Secure Payment Portal</p>
            </div>

            {{-- Customer Info --}}
            <div class="px-6 py-4 bg-gray-50 border-b">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs text-gray-500 uppercase tracking-wide">Customer</p>
                        <p class="font-semibold text-gray-900">{{ $customer->fullname }}</p>
                        <p class="text-sm text-gray-500">{{ $customer->account }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-gray-500 uppercase tracking-wide">Package</p>
                        <p class="font-semibold text-gray-900">{{ $customer->package }}</p>
                        @if($customer->status === 'off')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">
                            Expired
                        </span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                            Active
                        </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Payment Details --}}
            <div class="px-6 py-6">
                {{-- Balance Info --}}
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Balance</p>
                        <p class="text-lg font-bold {{ $customer->balance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            KES {{ number_format($customer->balance) }}
                        </p>
                    </div>
                    @if($customer->charges > 0)
                    <div class="bg-amber-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-amber-600">Pending Charges</p>
                        <p class="text-lg font-bold text-amber-600">
                            KES {{ number_format($customer->charges) }}
                        </p>
                    </div>
                    @else
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Package Price</p>
                        <p class="text-lg font-bold text-gray-900">
                            KES {{ number_format($package->price ?? 0) }}
                        </p>
                    </div>
                    @endif
                </div>

                {{-- Amount to Pay --}}
                <div class="bg-indigo-50 rounded-xl p-4 mb-6 text-center">
                    <p class="text-sm text-indigo-600 mb-1">Amount to Pay</p>
                    <p class="text-3xl font-bold text-indigo-700">KES {{ number_format($amount) }}</p>
                    <p class="text-xs text-indigo-500 mt-1">
                        {{ ucfirst($paymentLink->purpose) }} Payment
                        @if($paymentLink->description)
                        - {{ $paymentLink->description }}
                        @endif
                    </p>
                </div>

                {{-- Payment Form --}}
                <div id="paymentForm">
                    <div class="space-y-4">
                        {{-- Phone Number --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">M-Pesa Phone Number</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </span>
                                <input 
                                    type="tel" 
                                    id="phoneNumber"
                                    value="{{ $customer->contact }}"
                                    placeholder="254712345678"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-lg"
                                >
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Enter the phone number to receive M-Pesa prompt</p>
                        </div>

                        {{-- Custom Amount (optional) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Amount (KES)
                                <span class="text-gray-400 font-normal">- or pay different amount</span>
                            </label>
                            <input 
                                type="number" 
                                id="paymentAmount"
                                value="{{ $amount }}"
                                min="1"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-lg"
                            >
                        </div>

                        {{-- Pay Button --}}
                        <button 
                            type="button"
                            id="payButton"
                            onclick="initiatePayment()"
                            class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-4 rounded-lg font-semibold text-lg hover:from-green-600 hover:to-green-700 transition-all flex items-center justify-center gap-2"
                        >
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            Pay with M-Pesa
                        </button>
                    </div>
                </div>

                {{-- Processing State --}}
                <div id="processingState" class="hidden text-center py-8">
                    <div class="relative w-20 h-20 mx-auto mb-4">
                        <div class="absolute inset-0 bg-green-500 rounded-full pulse-ring"></div>
                        <div class="relative w-20 h-20 bg-green-500 rounded-full flex items-center justify-center">
                            <svg class="w-10 h-10 text-white animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-2">Check Your Phone</h3>
                    <p class="text-gray-500 mb-4" id="processingText">Enter your M-Pesa PIN to complete payment</p>
                    <p class="text-sm text-gray-400">Waiting... <span id="countdown">60</span>s</p>
                </div>

                {{-- Success State --}}
                <div id="successState" class="hidden text-center py-8">
                    <div class="w-20 h-20 bg-green-100 rounded-full mx-auto mb-4 flex items-center justify-center">
                        <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-green-600 mb-2">Payment Successful!</h3>
                    <p class="text-gray-500">Your internet service has been activated.</p>
                </div>

                {{-- Error State --}}
                <div id="errorState" class="hidden text-center py-8">
                    <div class="w-20 h-20 bg-red-100 rounded-full mx-auto mb-4 flex items-center justify-center">
                        <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-red-600 mb-2">Payment Failed</h3>
                    <p class="text-gray-500 mb-4" id="errorText">An error occurred</p>
                    <button 
                        type="button"
                        onclick="resetForm()"
                        class="px-6 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200"
                    >
                        Try Again
                    </button>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-4 bg-gray-50 border-t text-center">
                <p class="text-xs text-gray-500">
                    Secure payment powered by M-Pesa
                </p>
                @if(!empty($settings['company_telephone']))
                <p class="text-xs text-gray-400 mt-1">
                    Need help? Call {{ $settings['company_telephone'] }}
                </p>
                @endif
            </div>
        </div>

        {{-- Link Expiry Notice --}}
        <p class="text-center text-white/80 text-xs mt-4">
            This link expires in {{ $paymentLink->getExpiryText() }}
        </p>
    </div>

    <script>
        const token = '{{ $paymentLink->token }}';
        let checkoutRequestID = null;
        let pollInterval = null;
        let pollCount = 0;
        const maxPolls = 12;

        async function initiatePayment() {
            const phone = document.getElementById('phoneNumber').value;
            const amount = document.getElementById('paymentAmount').value;

            if (!phone || phone.length < 9) {
                alert('Please enter a valid phone number');
                return;
            }

            // Show processing
            document.getElementById('paymentForm').classList.add('hidden');
            document.getElementById('processingState').classList.remove('hidden');

            try {
                const response = await fetch('{{ route("payment.initiate") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ token, phone, amount })
                });

                const data = await response.json();

                if (data.checkoutRequestID) {
                    checkoutRequestID = data.checkoutRequestID;
                    document.getElementById('processingText').textContent = data.message || 'Enter your M-Pesa PIN';
                    
                    // Start polling after 5 seconds
                    setTimeout(startPolling, 5000);
                } else {
                    showError(data.message || 'Failed to initiate payment');
                }
            } catch (error) {
                console.error(error);
                showError('Network error. Please try again.');
            }
        }

        function startPolling() {
            pollCount = 0;
            updateCountdown();
            pollInterval = setInterval(pollForResult, 5000);
        }

        async function pollForResult() {
            pollCount++;
            updateCountdown();

            if (pollCount >= maxPolls) {
                clearInterval(pollInterval);
                showError('Payment timeout. If you completed payment, it will be processed shortly.');
                return;
            }

            try {
                const response = await fetch('{{ route("payment.query") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ token, checkout_id: checkoutRequestID })
                });

                const data = await response.json();

                if (data.completed || data.ResultCode === '0') {
                    clearInterval(pollInterval);
                    showSuccess();
                    return;
                }

                if (data.pending) {
                    document.getElementById('processingText').textContent = 'Processing payment...';
                    return;
                }

                if (data.ResultCode && data.ResultCode !== '4999') {
                    clearInterval(pollInterval);
                    showError(data.message || 'Payment failed');
                }
            } catch (error) {
                console.error(error);
            }
        }

        function updateCountdown() {
            const remaining = Math.max(0, (maxPolls - pollCount) * 5);
            document.getElementById('countdown').textContent = remaining;
        }

        function showSuccess() {
            document.getElementById('processingState').classList.add('hidden');
            document.getElementById('successState').classList.remove('hidden');
        }

        function showError(message) {
            document.getElementById('processingState').classList.add('hidden');
            document.getElementById('errorState').classList.remove('hidden');
            document.getElementById('errorText').textContent = message;
        }

        function resetForm() {
            document.getElementById('errorState').classList.add('hidden');
            document.getElementById('paymentForm').classList.remove('hidden');
            pollCount = 0;
            checkoutRequestID = null;
        }
    </script>
</body>
</html>