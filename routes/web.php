<?php

use App\Http\Controllers\BankTransferPaymentController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\NasController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadStageController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SystemPaymentController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\ReferralProgramController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\CaptivePortalController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\ServerMetricsController;
use App\Http\Controllers\TicketController;
use Laravel\Horizon\Horizon;
use App\Http\Controllers\SmartOltController;
use App\Http\Controllers\GenieACSController;
use App\Http\Controllers\RouterSetupController;
use App\Http\Controllers\CaptiveAdController;
use App\Http\Controllers\CaptivePortalBrandingController;
use App\Http\Controllers\NetPointsController;
use App\Http\Controllers\AIRevenueDashboardController;
use App\Http\Controllers\OffPeakSettingsController;
use App\Http\Controllers\FupController;
use App\Http\Controllers\MikrotikImportController;
use App\Http\Controllers\PlanInvoiceController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\Auth\SecureCrossAuthController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NoticeBoardController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\NotificationSettingsController;

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

if (!defined('DEMO_USER_EMAIL')) {
    define('DEMO_USER_EMAIL', env('DEMO_USER_EMAIL', 'demo@radiaxisp.com'));
}

if (!defined('AUTH_BASE_URL')) {
    define('AUTH_BASE_URL', 'https://auth.radiaxisp.com');
}

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', 'https://app.radiaxisp.com');
}

/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
*/

if (!function_exists('isDemoUser')) {
    function isDemoUser(): bool {
        return auth()->check() && auth()->user()->email === DEMO_USER_EMAIL;
    }
}

/*
|--------------------------------------------------------------------------
| Landing Page Routes (radiaxisp.com)
|--------------------------------------------------------------------------
*/
Route::domain('radiaxisp.com')->group(function () {
    Route::get('/', [LandingController::class, 'index'])->name('landing');
    Route::get('/features', [LandingController::class, 'features'])->name('landing.features');
    Route::get('/pricing', [LandingController::class, 'pricing'])->name('landing.pricing');
    Route::get('/about', [LandingController::class, 'about'])->name('landing.about');
    Route::get('/contact', [LandingController::class, 'contact'])->name('landing.contact');
    Route::get('/blog', [LandingController::class, 'blog'])->name('landing.blog');
    Route::get('/blog/{slug}', [LandingController::class, 'blogPost'])->name('landing.blog.post');
    Route::get('/privacy-policy', [LandingController::class, 'privacy'])->name('landing.privacy');
    Route::get('/terms-of-service', [LandingController::class, 'terms'])->name('landing.terms');
    Route::get('/cookie-policy', [LandingController::class, 'cookies'])->name('landing.cookies');
    Route::post('/contact', [LandingController::class, 'submitContact'])->name('landing.contact.submit');
    Route::post('/newsletter', [LandingController::class, 'subscribeNewsletter'])->name('landing.newsletter');
    Route::get('/unsubscribe/{token?}', [LandingController::class, 'unsubscribeNewsletter'])->name('landing.unsubscribe');
    Route::post('/request-demo', [LandingController::class, 'requestDemo'])->name('landing.demo.request');
    Route::get('/login', fn() => redirect()->away(AUTH_BASE_URL . '/login'))->name('landing.login');
    Route::get('/register', fn() => redirect()->away(AUTH_BASE_URL . '/register/company'))->name('landing.register');
    Route::get('/demo', fn() => redirect()->away('https://demo.radiaxisp.com'))->name('landing.demo');
    Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('landing.sitemap');
    Route::get('/robots.txt', [LandingController::class, 'robots'])->name('landing.robots');
});

/*
|--------------------------------------------------------------------------
| WWW Redirect (www.radiaxisp.com -> radiaxisp.com)
|--------------------------------------------------------------------------
*/
Route::domain('www.radiaxisp.com')->group(function () {
    Route::any('{any?}', fn($any = null) => redirect()->away('https://radiaxisp.com/' . ($any ?? ''), 301))
        ->where('any', '.*');
});

/*
|--------------------------------------------------------------------------
| Demo Subdomain Routes (demo.radiaxisp.com)
|--------------------------------------------------------------------------
*/
Route::domain('demo.radiaxisp.com')->group(function () {
    
    // Root
    Route::get('/', function () {
        if (isDemoUser()) {
            return redirect('/home');
        }
        return redirect('/demo-login');
    });

    // Demo auto-login
    Route::get('/demo-login', function () {
        // If logged in as real user, log them out first
        if (auth()->check() && !isDemoUser()) {
            auth()->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
        
        // If already demo user, go home
        if (isDemoUser()) {
            return redirect('/home');
        }
        
        // Login as demo user
        $demoUser = \App\Models\User::where('email', DEMO_USER_EMAIL)->first();
        
        if ($demoUser) {
            auth()->login($demoUser);
            request()->session()->regenerate();
            return redirect('/home');
        }
        
        return redirect()->away('https://radiaxisp.com')->with('error', 'Demo not available');
    })->name('demo.login');

    // Login redirects to demo-login
    Route::get('/login', fn() => redirect('/demo-login'))->name('demo.login.redirect');

    // Sign up routes - LOG OUT first, then go to auth
    Route::get('/signup', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->away(AUTH_BASE_URL . '/register/company');
    })->name('demo.signup');

    Route::get('/register', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->away(AUTH_BASE_URL . '/register/company');
    })->name('demo.register');

    Route::get('/register/company', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->away(AUTH_BASE_URL . '/register/company');
    })->name('demo.company.register');

    // Logout
    Route::match(['get', 'post'], '/logout', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/demo-login');
    })->name('demo.logout');

    // Block these on demo
    Route::get('/auth/secure-callback', fn() => redirect('/demo-login'))->name('demo.auth.secure.callback');
    Route::get('/forgot-password', fn() => redirect('/demo-login')->with('info', 'Not available in demo'))->name('demo.password.request');
    Route::get('/auth/google', fn() => redirect('/demo-login')->with('info', 'Not available in demo'))->name('demo.auth.google');
    
    // Block session management on demo
    Route::get('/account/sessions', fn() => redirect('/home')->with('info', 'Session management not available in demo'))->name('demo.sessions');
});

/*
|--------------------------------------------------------------------------
| App Subdomain Routes (app.radiaxisp.com)
|--------------------------------------------------------------------------
*/
Route::domain('app.radiaxisp.com')->group(function () {
    
    // Root redirect
    Route::get('/', function () {
        if (auth()->check()) {
            if (isDemoUser()) {
                return redirect()->away('https://demo.radiaxisp.com/home');
            }
            
            return match(auth()->user()->type) {
                'super admin' => redirect('/dashboard'),
                'company' => redirect('/home'),
                default => redirect('/user-dashboard'),
            };
        }
        return redirect()->away(AUTH_BASE_URL . '/login');
    });

    // ==================== AUTH REDIRECTS ====================
    // These routes redirect to auth.radiaxisp.com
    // The 'login' name is IMPORTANT for Laravel's auth middleware
    
    Route::get('/login', function () {
        if (auth()->check()) {
            if (isDemoUser()) {
                return redirect()->away('https://demo.radiaxisp.com/home');
            }
            return redirect('/home');
        }
        return redirect()->away(AUTH_BASE_URL . '/login');
    })->name('login'); // This is the default Laravel auth redirect

    Route::get('/register', fn() => redirect()->away(AUTH_BASE_URL . '/register/company'))
        ->name('register');
    
    Route::get('/register/company', fn() => redirect()->away(AUTH_BASE_URL . '/register/company'))
        ->name('app.company.register');

    Route::get('/forgot-password', fn() => redirect()->away(AUTH_BASE_URL . '/forgot-password'))
        ->name('password.request');

    // ==================== AUTH CALLBACK ====================
    Route::get('/auth/secure-callback', function (\Illuminate\Http\Request $request) {
        return app(SecureCrossAuthController::class)->callback($request);
    })->name('auth.secure.callback');

    Route::post('/auth/refresh', function (\Illuminate\Http\Request $request) {
        return app(SecureCrossAuthController::class)->refresh($request);
    })->name('auth.refresh');

    // ==================== LOGOUT ====================
    Route::match(['get', 'post'], '/logout', function (\Illuminate\Http\Request $request) {
        $user = auth()->user();
        
        if ($user) {
            // End session in user_sessions table
            if (class_exists(\App\Models\UserSession::class)) {
                \App\Models\UserSession::where('user_id', $user->id)
                    ->where('session_id', session()->getId())
                    ->update([
                        'logout_at' => now(),
                        'is_current' => false,
                    ]);
            }
            
            // Log logout
            if (class_exists(\App\Models\LoginHistory::class)) {
                try {
                    \App\Models\LoginHistory::create([
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'status' => 'logout',
                        'created_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    \Log::warning('Failed to log logout: ' . $e->getMessage());
                }
            }
        }
        
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->away(AUTH_BASE_URL . '/login');
    })->name('logout');
});

/*
|--------------------------------------------------------------------------
| Checkout Subdomain Routes (checkout.radiaxisp.com)
|--------------------------------------------------------------------------
*/
Route::domain('checkout.radiaxisp.com')->group(function () {
    
    // Health check
    Route::get('/ping', fn() => 'pong');
    
    // Main checkout page
    Route::get('/{token}', [CheckoutController::class, 'show'])
        ->name('checkout.show')
        ->where('token', '[a-zA-Z0-9]{8,32}');
    
    // API endpoints
    Route::prefix('api')->group(function () {
        Route::post('/mpesa/initiate', [CheckoutController::class, 'initiateMpesa'])->name('checkout.mpesa.initiate');
        Route::post('/mpesa/query', [CheckoutController::class, 'queryMpesa'])->name('checkout.mpesa.query');
        Route::post('/status', [CheckoutController::class, 'getCustomerStatus'])->name('checkout.status');
        Route::post('/paystack/initiate', [CheckoutController::class, 'initiatePaystack'])->name('checkout.paystack.initiate');
        Route::post('/paystack/verify', [CheckoutController::class, 'verifyPaystack'])->name('checkout.paystack.verify');
    });
    
    // Paystack callback
    Route::get('/callback/paystack/{token}', [CheckoutController::class, 'handlePaystackCallback'])
        ->name('checkout.paystack.callback');
});

/*
|--------------------------------------------------------------------------
| Hotspot Captive Portal Routes (hotspot.radiaxisp.com)
|--------------------------------------------------------------------------
*/
Route::domain('hotspot.radiaxisp.com')->group(function () {
    Route::middleware([])->get('/hs/ping', fn() => 'pong');

    Route::middleware(['web'])->group(function () {
        Route::get('hs/{nas_ip}/{mac?}', [CaptivePortalController::class, 'showLogin'])->name('captive.showLogin');
        Route::get('hs/{nas_ip}/Buy-Package', [CaptivePortalController::class, 'cleanLogin'])->name('captive.cleanLogin');
        Route::post('/hs/process-customer', [CaptivePortalController::class, 'processCustomer'])->name('processCustomer');
        Route::post('/hs/redeem-voucher', [CaptivePortalController::class, 'reedemVoucher'])->name('reedemVoucher');
        Route::post('/hs/query-mpesa', [CaptivePortalController::class, 'processQueryMpesa'])->name('processQueryMpesa');
        Route::post('/hs/connect', [CaptivePortalController::class, 'connect'])->name('captive.connect');
        Route::post('/hs/check-paid', [CaptivePortalController::class, 'checkPaid'])->name('checkPaid');
        Route::get('/captive/qr/{token}', [CaptivePortalController::class, 'scanPayment'])->name('captive.scanPayment');
        Route::post('/captive/generate-qr', [CaptivePortalController::class, 'generatePaymentQR'])->name('captive.generateQR');
        Route::post('/captive/login-receipt', [CaptivePortalController::class, 'loginWithReceipt'])->name('captive.loginWithReceipt');
        Route::post('/captive/qr-payment', [CaptivePortalController::class, 'processQRPayment'])->name('captive.processQRPayment');
        Route::post('/captive/qr-payment/query', [CaptivePortalController::class, 'queryQRPayment'])->name('captive.queryQRPayment');
        Route::post('/captive/qr-session/status', [CaptivePortalController::class, 'checkQRSessionStatus'])->name('captive.checkQRSessionStatus');
        Route::post('/captive/pay-for-device', [CaptivePortalController::class, 'payForDevice'])->name('captive.payForDevice');
        Route::post('/captive/paystack/initialize', [CaptivePortalController::class, 'initializePaystackPayment'])->name('captive.paystack.initialize');
        Route::get('/captive/paystack/callback/{nas_ip}/{mac}', [CaptivePortalController::class, 'handlePaystackCallback'])->name('captive.paystack.callback');
        Route::post('/captive/paystack/verify', [CaptivePortalController::class, 'verifyPaystackPayment'])->name('captive.paystack.verify');
        Route::post('/captive/zenopay/initialize', [CaptivePortalController::class, 'initializeZenopayPayment'])->name('captive.zenopay.initialize');
        Route::post('/captive/zenopay/verify', [CaptivePortalController::class, 'verifyZenopayPayment'])->name('captive.zenopay.verify');
        Route::post('/webhooks/zenopay', [CaptivePortalController::class, 'handleZenopayWebhook'])->name('webhooks.zenopay');
        Route::post('/captive/query-device-payment', [CaptivePortalController::class, 'queryDevicePayment'])->name('captive.queryDevicePayment');
        Route::post('/captive/share-subscription', [CaptivePortalController::class, 'generateShareLink'])->name('captive.generateShareLink');
        Route::get('/captive/join/{token}/{customer}', [CaptivePortalController::class, 'joinSubscription'])->name('captive.joinSubscription');
        Route::post('/captive/join-subscription', [CaptivePortalController::class, 'processJoinSubscription'])->name('captive.processJoinSubscription');
    });
});

/*
|--------------------------------------------------------------------------
| Protected Routes (Both app and demo subdomains)
|--------------------------------------------------------------------------
*/
Route::group(['middleware' => ['auth', 'verified', 'demo', 'check.force.logout']], function () {

    // ==================== DASHBOARD ====================
    Route::get('dashboard', [DashboardController::class, 'clientView'])->name('dashboard');
    Route::get('home', [DashboardController::class, 'show_dashboard'])->name('home');
    Route::get('user-dashboard', [DashboardController::class, 'userDashboard'])->name('user.dashboard');
    Route::get('/server-metrics', [ServerMetricsController::class, 'getMetrics'])->name('server.metrics');
    Route::get('register-urls', [MpesaController::class, 'RegisterUrl'])->name('RegisterUrl');

    // ==================== AI REVENUE DASHBOARD ====================
    Route::prefix('dashboard')->group(function () {
        Route::get('/ai-revenue', [AIRevenueDashboardController::class, 'index'])->name('dashboard.ai-revenue');
    });

    Route::prefix('dashboard/api/ai')->group(function () {
        Route::get('/dashboard-data', [AIRevenueDashboardController::class, 'getDashboardData'])->name('api.dashboard.data');
        Route::get('/forecast', [AIRevenueDashboardController::class, 'getForecast'])->name('api.forecast');
        Route::get('/churn', [AIRevenueDashboardController::class, 'getChurnPredictions'])->name('api.churn');
        Route::get('/trends', [AIRevenueDashboardController::class, 'getTrends'])->name('api.trends');
        Route::get('/segments', [AIRevenueDashboardController::class, 'getSegments'])->name('api.segments');
        Route::get('/extended', [AIRevenueDashboardController::class, 'getExtendedData'])->name('api.extended');
        Route::get('/model-accuracy', [AIRevenueDashboardController::class, 'getModelAccuracy'])->name('api.model-accuracy');
        Route::post('/update-actual', [AIRevenueDashboardController::class, 'updatePredictionActual'])->name('api.update-actual');
        Route::get('/export', [AIRevenueDashboardController::class, 'export'])->name('api.export');
    });

    // ==================== FUP MANAGEMENT ====================
    Route::prefix('fup')->name('fup.')->group(function () {
        Route::get('/', [FupController::class, 'index'])->name('index');
        Route::get('/customer/{customerId}', [FupController::class, 'show'])->name('show');
        Route::post('/throttle/{customerId}', [FupController::class, 'throttle'])->name('throttle');
        Route::post('/restore/{customerId}', [FupController::class, 'restore'])->name('restore');
        Route::post('/reset/{customerId}', [FupController::class, 'reset'])->name('reset');
        Route::post('/bulk-throttle', [FupController::class, 'bulkThrottle'])->name('bulk-throttle');
        Route::post('/bulk-restore', [FupController::class, 'bulkRestore'])->name('bulk-restore');
        Route::post('/process-all', [FupController::class, 'processAll'])->name('process-all');
        Route::get('/stats', [FupController::class, 'stats'])->name('stats');
    });

    // ==================== USER MANAGEMENT ====================
    Route::get('profile', [UserController::class, 'profile'])->name('profile');
    Route::get('users/export', [UserController::class, 'export'])->name('users.export');
    Route::get('users-view', [UserController::class, 'filterUserView'])->name('filter.user.view');
    Route::get('checkuserexists', [UserController::class, 'checkUserExists'])->name('user.exists');
    Route::resource('users', UserController::class);
    Route::any('edit-profile', [UserController::class, 'editprofile'])->name('update.account');
    Route::post('change-password', [UserController::class, 'updatePassword'])->name('update.password');
    Route::any('user-reset-password/{id}', [UserController::class, 'userPassword'])->name('users.reset');
    Route::post('user-reset-password/{id}', [UserController::class, 'userPasswordReset'])->name('user.password.update');
    Route::get('company-info/{id}', [UserController::class, 'companyInfo'])->name('user.company.info');
    Route::post('user-unable', [UserController::class, 'userUnable'])->name('user.unable');
    Route::post('/change/mode', [UserController::class, 'changeMode'])->name('change.mode');
    Route::get('users/{id}/login-with-company', [UserController::class, 'LoginWithCompany'])->name('login.with.company');
    Route::get('login-with-company/exit', [UserController::class, 'ExitCompany'])->name('exit.company');
    Route::get('user-login/{id}', [UserController::class, 'LoginManage'])->name('users.login');
    Route::get('/userlogs', [UserController::class, 'userLog'])->name('user.userlog');
    Route::get('userlogs/{id}', [UserController::class, 'userLogView'])->name('user.userlogview');
    Route::delete('userlogs/{id}', [UserController::class, 'userLogDestroy'])->name('user.userlogdestroy');
    Route::post('/profile', [UserController::class, 'updateProfile'])->name('update.profile');
    Route::get('user/info/{id}', [UserController::class, 'userInfo'])->name('users.info');
    Route::get('user/{id}/info/{type}', [UserController::class, 'getProjectTask'])->name('user.info.popup');
    Route::get('/search', [UserController::class, 'search'])->name('search.json');
    Route::get('user/{id}/plan', [UserController::class, 'upgradePlan'])->name('plan.upgrade');
    Route::get('user/{id}/renew', [UserController::class, 'RenewPlan'])->name('plan.renew');
    Route::post('/user/theme-toggle', [UserController::class, 'toggleTheme'])->name('user.theme.toggle');
 
    // ==================== ORDERS ====================
    Route::get('/orders', [SystemPaymentController::class, 'index'])->name('order.index');
    Route::get('/refund/{id}/{user_id}', [SystemPaymentController::class, 'refund'])->name('order.refund');
    Route::get('/stripe/{code}', [SystemPaymentController::class, 'stripe'])->name('stripe');
    Route::post('/stripe', [SystemPaymentController::class, 'stripePost'])->name('stripe.post');
    Route::post('order/{id}/changeaction', [BankTransferPaymentController::class, 'changeStatus'])->name('order.changestatus');
    Route::delete('order/{id}', [BankTransferPaymentController::class, 'orderDestroy'])->name('order.destroy');
    Route::get('order/{id}/action', [BankTransferPaymentController::class, 'action'])->name('order.action');

    // ==================== NOTICE BOARD ====================
    Route::resource('notice-board', NoticeBoardController::class);
    Route::post('notice-board/{noticeBoard}/dismiss', [NoticeBoardController::class, 'dismiss'])->name('notice-board.dismiss');
    Route::get('changelog', [NoticeBoardController::class, 'changelog'])->name('changelog');

    // ==================== PLANS ====================
    Route::prefix('plans')->name('plans.')->group(function () {
        Route::get('/', [PlanController::class, 'index'])->name('index');
        Route::get('/create', [PlanController::class, 'create'])->name('create');
        Route::post('/', [PlanController::class, 'store'])->name('store');
        Route::get('/{plan}', [PlanController::class, 'show'])->name('show');
        Route::get('/{plan}/edit', [PlanController::class, 'edit'])->name('edit');
        Route::put('/{plan}', [PlanController::class, 'update'])->name('update');
        Route::delete('/{plan}', [PlanController::class, 'destroy'])->name('destroy');
        Route::get('/available', [PlanController::class, 'available'])->name('available');
        Route::post('/disable', [PlanController::class, 'planDisable'])->name('disable');
        Route::get('/{plan}/statistics', [PlanController::class, 'planStatistics'])->name('statistics');
        Route::get('/{plan}/companies', [PlanController::class, 'companiesByPlan'])->name('companies');
        Route::get('/export', [PlanController::class, 'export'])->name('export');
        Route::get('/{code}/trial', [PlanController::class, 'planTrial'])->name('trial');
        Route::get('/{code}/user', [PlanController::class, 'userPlan'])->name('user');
        Route::get('/calculate-bill', [PlanController::class, 'calculateBill'])->name('calculate-bill');
        Route::post('/pricing-estimate', [PlanController::class, 'getPricingEstimate'])->name('pricing-estimate');
        Route::post('/renew/mpesa', [PlanController::class, 'initiateRenewal'])->name('renew.mpesa');
        Route::post('/renew/verify', [PlanController::class, 'verifyRenewal'])->name('renew.verify');
        Route::post('/payment/status', [PlanController::class, 'checkPaymentStatus'])->name('payment.status');
        Route::post('/process-trial-expirations', [PlanController::class, 'processTrialExpirations'])->name('process-trials');
        Route::post('/process-monthly-invoicing', [PlanController::class, 'processMonthlyInvoicing'])->name('process-invoicing');
        Route::post('/mark-overdue-invoices', [PlanController::class, 'markOverdueInvoices'])->name('mark-overdue');
        Route::post('/process-unpaid-suspensions', [PlanController::class, 'processUnpaidInvoiceSuspensions'])->name('process-suspensions');
    });

    // ==================== COMPANY MANAGEMENT (Super Admin) ====================
    Route::prefix('company')->name('company.')->group(function () {
        Route::post('/{id}/start-trial', [UserController::class, 'startTrial'])->name('start-trial');
        Route::post('/{id}/activate', [UserController::class, 'activateCompany'])->name('activate');
        Route::post('/{id}/suspend', [UserController::class, 'suspendCompany'])->name('suspend');
        Route::post('/{id}/deactivate', [UserController::class, 'deactivateCompany'])->name('deactivate');
        Route::post('/{id}/reactivate', [UserController::class, 'reactivateCompany'])->name('reactivate');
        Route::post('/{id}/extend-trial', [UserController::class, 'extendTrial'])->name('extend-trial');
        Route::post('/{id}/update-plan', [UserController::class, 'updateCompanyPlan'])->name('update-plan');
        Route::get('/{id}/status-history', [UserController::class, 'companyStatusHistory'])->name('status-history');
        Route::get('/{id}/invoices', [UserController::class, 'companyInvoices'])->name('invoices');
        Route::get('/{id}/info', [UserController::class, 'companyInfo'])->name('info');
        Route::get('/{id}/details', [UserController::class, 'getCompanyDetails'])->name('details');
        Route::post('/{id}/custom-invoice', [UserController::class, 'createCustomInvoice'])->name('custom-invoice');
    });

    // Legacy plan routes
    Route::get('plan-trial/{id}', [PlanController::class, 'planTrial'])->name('plan.trial');
    Route::post('plan-disable', [PlanController::class, 'planDisable'])->name('plan.disable');
    Route::get('user/{id}/plan/{pid}', [UserController::class, 'activePlan'])->name('plan.active');
    Route::post('/plan/renew/mpesa', [PlanController::class, 'initiateRenewal'])->name('plan.renew.mpesa');
    Route::post('/plan/renew/verify', [PlanController::class, 'verifyRenewal'])->name('plan.renew.verify');
    Route::get('/plan/calculate-bill', [PlanController::class, 'calculateBill'])->name('plan.calculate.bill');

    // ==================== INVOICES ====================
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [PlanInvoiceController::class, 'index'])->name('index');
        Route::get('/estimate', [PlanInvoiceController::class, 'estimate'])->name('estimate');
        Route::get('/{invoice}', [PlanInvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/download', [PlanInvoiceController::class, 'download'])->name('download');
        Route::post('/generate', [PlanInvoiceController::class, 'generate'])->name('generate');
        Route::post('/generate-all', [PlanInvoiceController::class, 'generateAll'])->name('generate.all');
        Route::post('/bulk-generate', [PlanInvoiceController::class, 'bulkGenerate'])->name('bulk-generate');
        Route::post('/custom', [PlanInvoiceController::class, 'createCustomInvoice'])->name('custom.store');
        Route::post('/generate-initial/{company}', [PlanInvoiceController::class, 'generateInitialInvoice'])->name('generate.initial');
        Route::post('/{invoice}/pay-mpesa', [PlanInvoiceController::class, 'payMpesa'])->name('pay-mpesa');
        Route::post('/{invoice}/verify', [PlanInvoiceController::class, 'verifyPayment'])->name('verify');
        Route::post('/{invoice}/cancel', [PlanInvoiceController::class, 'cancel'])->name('cancel');
        Route::delete('/{invoice}', [PlanInvoiceController::class, 'destroy'])->name('destroy');
        Route::post('/{invoice}/reminder', [PlanInvoiceController::class, 'sendReminder'])->name('reminder');
        Route::post('/{invoice}/record-payment', [PlanInvoiceController::class, 'recordManualPayment'])->name('record-payment');
        Route::post('/bulk-delete', [PlanInvoiceController::class, 'bulkDelete'])->name('bulk-delete');
        Route::post('/bulk-cancel', [PlanInvoiceController::class, 'bulkCancel'])->name('bulk-cancel');
        Route::post('/mark-overdue', [PlanInvoiceController::class, 'markOverdueInvoices'])->name('mark-overdue');
        Route::get('/stats/summary', [PlanInvoiceController::class, 'getStatsSummary'])->name('stats.summary');
    });

    // ==================== ACCOUNT SETTINGS ====================
    Route::prefix('account')->name('account.')->group(function () {
        // Email Change
        Route::post('/email/send-otp', [UserController::class, 'sendEmailChangeOtp'])->name('email.send-otp');
        Route::post('/email/verify-otp', [UserController::class, 'verifyEmailChangeOtp'])->name('email.verify-otp');
        Route::post('/email/resend-otp', [UserController::class, 'resendEmailChangeOtp'])->name('email.resend-otp');
        
        // Password Change
        Route::post('/password/change', [UserController::class, 'changePasswordAjax'])->name('password.change');
        
        // Session Management
        Route::prefix('sessions')->name('sessions.')->group(function () {
            Route::get('/', [SessionController::class, 'index'])->name('index');
            Route::get('/list', [SessionController::class, 'getActiveSessions'])->name('list');
            Route::delete('/{sessionId}', [SessionController::class, 'revokeSession'])->name('revoke');
            Route::post('/revoke-all', [SessionController::class, 'revokeAllSessions'])->name('revoke-all');
        });
        
        // Legacy device management
        Route::get('/devices', fn() => redirect()->route('account.sessions.index'))->name('devices');
        Route::delete('/devices/{session}', [SessionController::class, 'revokeSession'])->name('devices.terminate');
        Route::post('/devices/terminate-others', [SessionController::class, 'revokeAllSessions'])->name('devices.terminate-others');
        
        // Login history
        Route::get('/login-history', [SessionController::class, 'loginHistory'])->name('login-history');
        
        // Security settings
        Route::get('/security', [SecurityController::class, 'index'])->name('security');
        Route::post('/security/change-password', [SecurityController::class, 'changePassword'])->name('security.change-password');
        Route::post('/security/enable-2fa', [SecurityController::class, 'enable2FA'])->name('security.enable-2fa');
        Route::post('/security/disable-2fa', [SecurityController::class, 'disable2FA'])->name('security.disable-2fa');
        
        // Google account linking
        Route::get('/link-google', [GoogleAuthController::class, 'link'])->name('link-google');
        Route::post('/unlink-google', [GoogleAuthController::class, 'unlink'])->name('unlink-google');
    });

    // ==================== ADMIN SESSION MANAGEMENT ====================
    Route::prefix('admin')->name('admin.')->middleware(['can:manage users'])->group(function () {
        Route::get('/users/{userId}/sessions', [SessionController::class, 'adminViewUserSessions'])->name('users.sessions');
        Route::post('/users/{userId}/force-logout', [SessionController::class, 'adminForceLogout'])->name('users.force-logout');
        Route::delete('/sessions/{sessionId}', [SessionController::class, 'adminRevokeSession'])->name('sessions.revoke');
        Route::get('/session-stats', [SessionController::class, 'adminSessionStats'])->name('session-stats');
        Route::post('/sessions/bulk-revoke', [SessionController::class, 'adminBulkRevoke'])->name('sessions.bulk-revoke');
    });

    // ==================== API ENDPOINTS ====================
    Route::post('/api/heartbeat', [SessionController::class, 'heartbeat'])->name('api.heartbeat');
    Route::get('/api/sessions', [SessionController::class, 'getActiveSessions'])->name('api.sessions');

    // ==================== COUPONS ====================
    Route::resource('coupons', CouponController::class);
    Route::get('/apply-coupon', [CouponController::class, 'applyCoupon'])->name('apply.coupon');

    // ==================== COOKIE CONSENT ====================
    Route::any('/cookie-consent', [SystemController::class, 'CookieConsent'])->name('cookie-consent');

    // ==================== PERMISSIONS & ROLES ====================
    Route::resource('roles', RoleController::class);
    Route::resource('permissions', PermissionController::class);

    // ==================== CUSTOMER CHECKOUT LINKS ====================
    Route::prefix('customer/{customer}/checkout')->name('customer.checkout.')->group(function () {
        Route::get('/link', [CheckoutController::class, 'getOrCreateLink'])->name('link');
        Route::post('/regenerate', [CheckoutController::class, 'regenerateLink'])->name('regenerate');
        Route::post('/send', [CheckoutController::class, 'sendLink'])->name('send');
    });

    // ==================== REFERRAL PROGRAM ====================
    Route::get('referral-program/company', [ReferralProgramController::class, 'companyIndex'])->name('referral-program.company');
    Route::resource('referral-program', ReferralProgramController::class);
    Route::get('request-amount-sent/{id}', [ReferralProgramController::class, 'requestedAmountSent'])->name('request.amount.sent');
    Route::get('request-amount-cancel/{id}', [ReferralProgramController::class, 'requestCancel'])->name('request.amount.cancel');
    Route::post('request-amount-store/{id}', [ReferralProgramController::class, 'requestedAmountStore'])->name('request.amount.store');
    Route::get('request-amount/{id}/{status}', [ReferralProgramController::class, 'requestedAmount'])->name('amount.request');

    // ==================== SETTINGS ====================
    Route::resource('systems', SystemController::class);
    Route::post('email-settings', [SystemController::class, 'saveEmailSettings'])->name('email.settings');
    Route::post('company-email-settings', [SystemController::class, 'saveCompanyEmailSettings'])->name('company.email.settings');
    Route::post('company-settings', [SystemController::class, 'saveCompanySettings'])->name('company.settings');
    Route::post('system-settings', [SystemController::class, 'saveSystemSettings'])->name('system.settings');
    Route::post('tracker-settings', [SystemController::class, 'saveTrackerSettings'])->name('tracker.settings');
    Route::post('slack-settings', [SystemController::class, 'saveSlackSettings'])->name('slack.settings');
    Route::post('telegram-settings', [SystemController::class, 'saveTelegramSettings'])->name('telegram.settings');
    Route::post('sms-settings', [SystemController::class, 'saveSMSSettings'])->name('sms.setting');
    Route::post('whatsapp-settings', [SystemController::class, 'saveWhatsappSettings'])->name('whatsapp.setting');
    Route::get('print-setting', [SystemController::class, 'printIndex'])->name('print.setting');
    Route::get('settings', [SystemController::class, 'companyIndex'])->name('settings');
    Route::post('business-setting', [SystemController::class, 'saveBusinessSettings'])->name('business.setting');
    Route::post('company-payment-setting', [SystemController::class, 'saveCompanyPaymentSettings'])->name('company.payment.settings');
    Route::post('currency-settings', [SystemController::class, 'saveCurrencySettings'])->name('currency.settings');
    Route::post('company-preview', [SystemController::class, 'currencyPreview'])->name('currency.preview');
    Route::post('/settings/payment/send-otp', [SystemController::class, 'sendPaymentSettingsOtp'])->name('settings.payment.send-otp');
    Route::post('/settings/payment/verify-otp', [SystemController::class, 'verifyPaymentSettingsOtp'])->name('settings.payment.verify-otp');
    Route::any('test-mail', [SystemController::class, 'testMail'])->name('test.mail');
    Route::post('test-mail/send', [SystemController::class, 'testSendMail'])->name('test.send.mail');
    Route::post('stripe-settings', [SystemController::class, 'savePaymentSettings'])->name('payment.settings');
    Route::post('pusher-setting', [SystemController::class, 'savePusherSettings'])->name('pusher.setting');
    Route::post('recaptcha-settings', [SystemController::class, 'recaptchaSettingStore'])->name('recaptcha.settings.store');
    Route::any('webhook-settings', [SystemController::class, 'webhook'])->name('webhook.settings');
    Route::get('webhook-settings/create', [SystemController::class, 'webhookCreate'])->name('webhook.create');
    Route::post('webhook-settings/store', [SystemController::class, 'webhookStore'])->name('webhook.store');
    Route::get('webhook-settings/{wid}/edit', [SystemController::class, 'webhookEdit'])->name('webhook.edit');
    Route::post('webhook-settings/{wid}/edit', [SystemController::class, 'webhookUpdate'])->name('webhook.update');
    Route::delete('webhook-settings/{wid}', [SystemController::class, 'webhookDestroy'])->name('webhook.destroy');
    Route::post('cookie-setting', [SystemController::class, 'saveCookieSettings'])->name('cookie.setting');
    Route::post('cache-settings', [SystemController::class, 'cacheSettingStore'])->name('cache.settings.store');

    // ==================== CUSTOMERS ====================
    Route::get('/customers/data', [CustomerController::class, 'datatable'])->name('customers.datatable');
    Route::get('export/customer', [CustomerController::class, 'export'])->name('customer.export');
    Route::get('import/customer/file', [CustomerController::class, 'importFile'])->name('customer.file.import');
    Route::post('import/customer', [CustomerController::class, 'customerImportdata'])->name('customer.import.data');
    Route::post('csv/import', [ImportController::class, 'fileImport'])->name('csv.import');
    Route::post('/customer/import', [CustomerController::class, 'directCustomerImport'])->name('customer.import');
    Route::get('import/csv/modal/', [ImportController::class, 'fileImportModal'])->name('csv.import.modal');
 
    // MikroTik Import
    Route::get('/customer/mikrotik-import', [MikrotikImportController::class, 'index'])->name('customer.mikrotik-import');
    Route::post('/customer/mikrotik-import/fetch', [MikrotikImportController::class, 'fetchFromRouter'])->name('customer.mikrotik-import.fetch');
    Route::get('/customer/mikrotik-import/{batchId}/review', [MikrotikImportController::class, 'review'])->name('customer.mikrotik-import.review');
    Route::post('/customer/mikrotik-import/toggle/{id}', [MikrotikImportController::class, 'toggleSelection'])->name('customer.mikrotik-import.toggle');
    Route::post('/customer/mikrotik-import/bulk-toggle', [MikrotikImportController::class, 'bulkToggleSelection'])->name('customer.mikrotik-import.bulk-toggle');
    Route::post('/customer/mikrotik-import/bulk-package', [MikrotikImportController::class, 'bulkAssignPackage'])->name('customer.mikrotik-import.bulk-package');
    Route::post('/customer/mikrotik-import/bulk-expiry', [MikrotikImportController::class, 'bulkAssignExpiry'])->name('customer.mikrotik-import.bulk-expiry');
    Route::post('/customer/mikrotik-import/map-profiles', [MikrotikImportController::class, 'mapProfileToPackage'])->name('customer.mikrotik-import.map-profiles');
    Route::post('/customer/mikrotik-import/execute', [MikrotikImportController::class, 'executeImport'])->name('customer.mikrotik-import.execute');
    Route::delete('/customer/mikrotik-import/{batchId}', [MikrotikImportController::class, 'deleteBatch'])->name('customer.mikrotik-import.delete');
    Route::patch('/customer/mikrotik-import/update/{id}', [MikrotikImportController::class, 'updateImport'])->name('customer.mikrotik-import.update');
    Route::post('/customer/mikrotik-import/fetch-chunked', [MikrotikImportController::class, 'fetchFromRouterChunked'])->name('customer.mikrotik-import.fetch-chunked');
    Route::post('/customer/mikrotik-import/clear-pending', [MikrotikImportController::class, 'clearPendingImports'])->name('customer.mikrotik-import.clear-pending');

    // Customer Bulk Actions
    Route::post('customers/bulk-delete', [CustomerController::class, 'bulkDelete'])->name('customers.bulkDelete');
    Route::post('customers/bulk-suspend', [CustomerController::class, 'bulkSuspend'])->name('customers.bulkSuspend');
    Route::post('customers/bulk-activate', [CustomerController::class, 'bulkActivate'])->name('customers.bulkActivate');
    Route::post('customers/bulk-change-plan', [CustomerController::class, 'bulkChangePlan'])->name('customers.bulkChangePlan');
    Route::post('customers/bulk-sms', [CustomerController::class, 'bulkSendSMS'])->name('customers.bulkSendSMS');
    Route::post('customers/bulk-extend', [CustomerController::class, 'bulkExtend'])->name('customers.bulkExtend');
    Route::post('customers/bulk-edit-expiry', [CustomerController::class, 'bulkEditExpiry'])->name('customers.bulkEditExpiry');
    Route::get('customers/get-all-ids', [CustomerController::class, 'getAllCustomerIds'])->name('customers.getAllIds');

    // Customer Notes
    Route::post('customer/{id}/note', [CustomerController::class, 'addNote'])->name('customer.addNote');
    Route::delete('customer/note/{noteId}', [CustomerController::class, 'deleteNote'])->name('customer.deleteNote');
    Route::post('customer/note/{noteId}/toggle-pin', [CustomerController::class, 'toggleNotePin'])->name('customer.toggleNotePin');

    // Customer Resource
    Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
    Route::resource('customer', CustomerController::class);

    // Customer Actions
    Route::post('customer/{id}/renew', [CustomerController::class, 'renewPackage'])->name('customer.renewPackage');
    Route::post('customer/{id}/renew-stk', [CustomerController::class, 'initiateRenewalStk'])->name('customer.initiateRenewalStk');
    Route::post('customer/{id}/renew-stk-query', [CustomerController::class, 'queryRenewalStk'])->name('customer.queryRenewalStk');
    Route::post('customer/{id}/update-expiry', [CustomerController::class, 'updateExpiry'])->name('customer.updateExpiry');
    Route::post('customer/{id}/update-extend', [CustomerController::class, 'updateExtend'])->name('customer.updateExtend');
    Route::post('customer/{id}/update-balance', [CustomerController::class, 'depositCash'])->name('customer.depositCash');
    Route::post('customer/{id}/initiate-stk', [CustomerController::class, 'initiateStk'])->name('customer.initiatestk');
    Route::post('customer/{id}/stk-query', [CustomerController::class, 'queryStk'])->name('customer.queryStk');
    Route::post('customer/{id}/resolve-payment', [CustomerController::class, 'resolvePayment'])->name('customer.resolvePayment');
    Route::post('customer/{id}/use-balance', [CustomerController::class, 'useBalance'])->name('customer.useBalance');
    Route::get('customer/{id}/add-child', [CustomerController::class, 'addChildAccount'])->name('customer.addChild');
    Route::post('customer/{id}/send-sms', [CustomerController::class, 'sendSMS'])->name('customer.sms');
    Route::get('customer/{username}/live-usage', [CustomerController::class, 'getLiveUsage'])->name('customer.liveUsage');
    Route::post('customer/{id}/change-plan', [CustomerController::class, 'changePlan'])->name('customer.changePlan');
    Route::post('customer/{id}/deactivate', [CustomerController::class, 'deactivate'])->name('customer.deactivate');
    Route::post('customer/{id}/clearmac', [CustomerController::class, 'clearMac'])->name('customer.clearmac');
    Route::post('customer/{id}/refresh', [CustomerController::class, 'refreshAccount'])->name('customer.refresh');
    Route::post('customer/{id}/corporate', [CustomerController::class, 'asCorporate'])->name('customer.corporate');
    Route::get('customer/{id}/suspend', [CustomerController::class, 'suspend'])->name('customer.suspend');
    Route::get('customer/{id}/unsuspend', [CustomerController::class, 'unsuspend'])->name('customer.unsuspend');
    Route::post('customer/{id}/override-package', [CustomerController::class, 'overridePackage'])->name('customer.overridePackage');
    Route::post('customer/{id}/fup/throttle', [CustomerController::class, 'fupThrottle'])->name('customer.fup.throttle');
    Route::post('customer/{id}/fup/restore', [CustomerController::class, 'fupRestore'])->name('customer.fup.restore');
    Route::post('customer/{id}/fup/reset', [CustomerController::class, 'fupReset'])->name('customer.fup.reset');
    Route::post('customers/fup/bulk-throttle', [CustomerController::class, 'fupBulkThrottle'])->name('customer.fup.bulk-throttle');
    Route::post('customers/fup/bulk-restore', [CustomerController::class, 'fupBulkRestore'])->name('customer.fup.bulk-restore');
    Route::post('customers/fup/process-all', [CustomerController::class, 'fupProcessAll'])->name('customer.fup.process-all');
    Route::get('customers/fup/stats', [CustomerController::class, 'fupStats'])->name('customer.fup.stats');
    Route::post('customers/refresh-radius', [CustomerController::class, 'refreshCustomerRadiusRecords'])->name('customers.refreshRadius');
    Route::post('customers/transaction-data', [CustomerController::class, 'transactionData'])->name('customer.transaction.data');

    // ==================== VOUCHERS ====================
    Route::post('/vouchers/{id}/resend-sms', [VoucherController::class, 'resendSMS'])->name('voucher.resend-sms');
    Route::resource('vouchers', VoucherController::class, ['names' => [
        'index' => 'voucher.index',
        'create' => 'voucher.create',
        'store' => 'voucher.store',
        'show' => 'voucher.show',
        'edit' => 'voucher.edit',
        'update' => 'voucher.update',
        'destroy' => 'voucher.destroy',
    ]]);
    Route::delete('/vouchers/mass-delete-used', [VoucherController::class, 'massDeleteUsed'])->name('vouchers.massDeleteUsed');
    Route::post('/vouchers/mass-delete-used-direct', [VoucherController::class, 'massDeleteUsed'])->name('vouchers.massDeleteUsedDirect');
    Route::delete('/vouchers/delete-by-package/{id}', [VoucherController::class, 'deleteByPackage'])->name('vouchers.deleteByPackage');

    // ==================== NOTIFICATION SETTINGS ====================
    Route::prefix('settings')->group(function () {
        Route::get('/notifications', [NotificationSettingsController::class, 'index'])->name('settings.notifications');
        Route::post('/notifications/update', [NotificationSettingsController::class, 'update'])->name('settings.notifications.update');
        Route::post('/notifications/bulk-update', [NotificationSettingsController::class, 'bulkUpdate'])->name('settings.notifications.bulk-update');
        Route::post('/notifications/toggle-all', [NotificationSettingsController::class, 'toggleAll'])->name('settings.notifications.toggle-all');
    });

    // ==================== NAS/SITES ====================
    Route::resource('nas', NasController::class)->parameters(['nas' => 'nas']);
    Route::post('nas/{id}/assign-package', [NasController::class, 'assignPackage'])->name('nas.assignPackage');
    Route::get('/nas/status-check', [NasController::class, 'statusCheck'])->name('nas.check');
    Route::post('/nas/status', [NasController::class, 'checkStatus'])->name('nas.checkStatus');
    Route::get('/nas/get-nas-status', [NasController::class, 'getNasStatusCheck'])->name('nas.getNasStatusCheck');
    Route::get('/nas/{nas}/dashboard', [NasController::class, 'dashboard'])->name('nas.dashboard');
    Route::get('/nas/{nas}/router-info', [NasController::class, 'getRouterInfo'])->name('nas.router-info');
    Route::get('/nas/{nas}/download-script', [NasController::class, 'downloadSetupScript'])->name('nas.downloadSetupScript');
    Route::get('/nas/{nas}/download-wireguard', [NasController::class, 'downloadWireGuardConfig'])->name('nas.downloadWireGuardConfig');
    Route::get('nas/download-hotspot/{nas_ip}', [NasController::class, 'downloadHotspotPage'])->name('nas.downloadHotspot');
    Route::get('/nas/{nas}/wizard', [RouterSetupController::class, 'wizard'])->name('nas.wizard');
    Route::get('/nas/{nas}/wizard/check-connection', [RouterSetupController::class, 'checkConnection'])->name('nas.wizard.check');
    Route::get('/nas/{nas}/wizard/interfaces', [RouterSetupController::class, 'getInterfaces'])->name('nas.wizard.interfaces');
    Route::post('/nas/{nas}/wizard/configure', [RouterSetupController::class, 'configure'])->name('nas.wizard.configure');
    Route::get('/nas/{nas}/wizard/scripts', [RouterSetupController::class, 'getScripts'])->name('nas.wizard.scripts');
    Route::post('/nas/{nas}/refresh-credentials', [NasController::class, 'refreshCredentials'])->name('nas.refreshCredentials');
    Route::post('/nas/{nas}/regenerate-nginx', [NasController::class, 'regenerateNginx'])->name('nas.regenerateNginx');
    Route::get('/nas/{nas}/access', [NasController::class, 'getRouterAccess'])->name('nas.getRouterAccess');
    Route::get('/nas/test-vpn', [NasController::class, 'testVpnConnection'])->name('nas.testVpn');
    Route::get('/nas/vpn-info', [NasController::class, 'getVpnServerInfo'])->name('nas.vpnInfo');
    Route::get('home/counts', [DashboardController::class, 'getNasCounts'])->name('nas.counts');

    // ==================== PACKAGES ====================
    Route::resource('packages', PackageController::class);
    Route::post('packages/refresh-radius', [PackageController::class, 'refreshRadiusRecords'])->name('packages.refreshRadius');

    // ==================== OFF-PEAK SETTINGS ====================
    Route::get('/settings/off-peak', [OffPeakSettingsController::class, 'index'])->name('settings.off-peak');
    Route::post('/settings/off-peak', [OffPeakSettingsController::class, 'store'])->name('settings.off-peak.store');
    Route::post('/settings/off-peak/package/{packageId}', [OffPeakSettingsController::class, 'updatePackageRule'])->name('settings.off-peak.package-rule');
    Route::delete('/settings/off-peak/package/{packageId}', [OffPeakSettingsController::class, 'deletePackageRule'])->name('settings.off-peak.package-rule.delete');

    // ==================== SMS ====================
    Route::get('sms/delivery', [SmsController::class, 'smsDelivery'])->name('sms.delivery');
    Route::get('sms/bulk', [SmsController::class, 'bulkSmsForm'])->name('sms.bulk.form');
    Route::post('sms/sendbulksms', [SmsController::class, 'sendBulkSms'])->name('sms.bulk.send');
    Route::resource('sms', SmsController::class)->parameters(['sms' => 'sms']);

    // ==================== LEADS ====================
    Route::post('/lead_stages/order', [LeadStageController::class, 'order'])->name('lead_stages.order');
    Route::resource('lead_stages', LeadStageController::class);
    Route::post('/leads/json', [LeadController::class, 'json'])->name('leads.json');
    Route::post('/leads/order', [LeadController::class, 'order'])->name('leads.order');
    Route::get('/leads/list', [LeadController::class, 'lead_list'])->name('leads.list');
    Route::post('/leads/{id}/file', [LeadController::class, 'fileUpload'])->name('leads.file.upload');
    Route::get('/leads/{id}/file/{fid}', [LeadController::class, 'fileDownload'])->name('leads.file.download');
    Route::delete('/leads/{id}/file/delete/{fid}', [LeadController::class, 'fileDelete'])->name('leads.file.delete');
    Route::post('/leads/{id}/note', [LeadController::class, 'noteStore'])->name('leads.note.store');
    Route::get('/leads/{id}/labels', [LeadController::class, 'labels'])->name('leads.labels');
    Route::post('/leads/{id}/labels', [LeadController::class, 'labelStore'])->name('leads.labels.store');
    Route::get('/leads/{id}/users', [LeadController::class, 'userEdit'])->name('leads.users.edit');
    Route::put('/leads/{id}/users', [LeadController::class, 'userUpdate'])->name('leads.users.update');
    Route::delete('/leads/{id}/users/{uid}', [LeadController::class, 'userDestroy'])->name('leads.users.destroy');
    Route::get('/leads/{id}/sources', [LeadController::class, 'sourceEdit'])->name('leads.sources.edit');
    Route::put('/leads/{id}/sources', [LeadController::class, 'sourceUpdate'])->name('leads.sources.update');
    Route::delete('/leads/{id}/sources/{uid}', [LeadController::class, 'sourceDestroy'])->name('leads.sources.destroy');
    Route::get('/leads/{id}/discussions', [LeadController::class, 'discussionCreate'])->name('leads.discussions.create');
    Route::post('/leads/{id}/discussions', [LeadController::class, 'discussionStore'])->name('leads.discussion.store');
    Route::get('/leads/{id}/show_convert', [LeadController::class, 'showConvertToDeal'])->name('leads.convert.deal');
    Route::post('/leads/{id}/convert', [LeadController::class, 'convertToDeal'])->name('leads.convert.to.deal');
    Route::get('/leads/export', [LeadController::class, 'export'])->name('leads.export');
    Route::get('import/leads/file', [LeadController::class, 'importFile'])->name('leads.import');
    Route::post('leads/import', [LeadController::class, 'fileImport'])->name('leads.file.import');
    Route::get('import/leads/modal', [LeadController::class, 'fileImportModal'])->name('leads.import.modal');
    Route::post('import/leads', [LeadController::class, 'leadImportdata'])->name('leads.import.data');
    Route::get('/leads/{id}/call', [LeadController::class, 'callCreate'])->name('leads.calls.create');
    Route::post('/leads/{id}/call', [LeadController::class, 'callStore'])->name('leads.calls.store');
    Route::get('/leads/{id}/call/{cid}/edit', [LeadController::class, 'callEdit'])->name('leads.calls.edit');
    Route::put('/leads/{id}/call/{cid}', [LeadController::class, 'callUpdate'])->name('leads.calls.update');
    Route::delete('/leads/{id}/call/{cid}', [LeadController::class, 'callDestroy'])->name('leads.calls.destroy');
    Route::get('/leads/{id}/email', [LeadController::class, 'emailCreate'])->name('leads.emails.create');
    Route::post('/leads/{id}/email', [LeadController::class, 'emailStore'])->name('leads.emails.store');
    Route::resource('leads', LeadController::class);
    Route::post('leads/{id}/status', [LeadController::class, 'updateStatus'])->name('leads.updateStatus');
    Route::get('lead/{id}/convert-to-ticket', [LeadController::class, 'convertToTicket'])->name('lead.convert.ticket');
    Route::post('lead/{id}/store-ticket', [LeadController::class, 'storeTicket'])->name('lead.store.ticket');
    Route::get('leads-simple/create', [LeadController::class, 'simpleCreate'])->name('leads.simple.create');
    Route::post('leads-simple', [LeadController::class, 'simpleStore'])->name('leads.simple.store');

    // ==================== TICKETS ====================
    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('tickets/{id}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::delete('tickets/{id}', [TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::post('tickets/{id}/status', [TicketController::class, 'updateStatus'])->name('tickets.status.update');
    Route::get('tickets/{id}/convert', [TicketController::class, 'showConvertToCustomer'])->name('tickets.convert');
    Route::post('tickets/{id}/convert', [TicketController::class, 'convertToCustomer'])->name('tickets.customer.store');
    Route::post('tickets/{ticket}/message', [TicketController::class, 'storeMessage'])->name('tickets.message.store');

    // ==================== REPORTS ====================
    Route::get('/daily-transactions', [TransactionController::class, 'index'])->name('transaction.index');
    Route::get('/period-transactions', [TransactionController::class, 'indexPeriod'])->name('transaction.period');
    Route::post('/period-transactions/data', [TransactionController::class, 'periodData'])->name('transaction.period.data');
    Route::get('/mpesa-transactions', [TransactionController::class, 'indexMpesa'])->name('transaction.mpesa');
    Route::get('/customer_balance', [TransactionController::class, 'indexBalance'])->name('transaction.balance');

    // ==================== INVOICES (Customer) ====================
    Route::get('invoice/{id}/duplicate', [InvoiceController::class, 'duplicate'])->name('invoice.duplicate');
    Route::get('invoice/{id}/payment/reminder', [InvoiceController::class, 'paymentReminder'])->name('invoice.payment.reminder');
    Route::post('invoice/customer', [InvoiceController::class, 'customer'])->name('invoice.customer');
    Route::get('invoice/{id}/sent', [InvoiceController::class, 'sent'])->name('invoice.sent');
    Route::get('invoice/{id}/resent', [InvoiceController::class, 'resent'])->name('invoice.resent');
    Route::get('invoice/{id}/payment', [InvoiceController::class, 'payment'])->name('invoice.payments');
    Route::post('invoice/{id}/payment', [InvoiceController::class, 'createPayment'])->name('invoice.payment');
    Route::post('invoice/{id}/payment/{pid}/destroy', [InvoiceController::class, 'paymentDestroy'])->name('invoice.payment.destroy');
    Route::get('invoice/items', [InvoiceController::class, 'items'])->name('invoice.items');
    Route::resource('invoice', InvoiceController::class);
    Route::get('export/invoice', [InvoiceController::class, 'export'])->name('invoice.export');
    Route::get('/customer/invoice/{id}/', [InvoiceController::class, 'invoiceLink'])->name('invoice.link.copy');

    // ==================== EXPENSES ====================
    Route::get('expense/pdf/{id}', [ExpenseController::class, 'expense'])->name('expense.pdf');
    Route::any('expense/customer', [ExpenseController::class, 'customer'])->name('expense.customer');
    Route::post('expense/vender', [ExpenseController::class, 'vender'])->name('expense.vender');
    Route::post('expense/employee', [ExpenseController::class, 'employee'])->name('expense.employee');
    Route::post('expense/product/destroy', [ExpenseController::class, 'productDestroy'])->name('expense.product.destroy');
    Route::post('expense/product', [ExpenseController::class, 'product'])->name('expense.product');
    Route::get('expense/{id}/payment', [ExpenseController::class, 'payment'])->name('expense.payment');
    Route::get('expense/items', [ExpenseController::class, 'items'])->name('expense.items');
    Route::resource('expense', ExpenseController::class);

    // ==================== SUPPORT ====================
    Route::get('support/{id}/reply', [SupportController::class, 'reply'])->name('support.reply');
    Route::post('support/{id}/reply', [SupportController::class, 'replyAnswer'])->name('support.reply.answer');
    Route::get('support/grid', [SupportController::class, 'grid'])->name('support.grid');
    Route::resource('support', SupportController::class);

    // ==================== CACHE CLEAR ====================
    Route::get('/config-cache', function () {
        Artisan::call('cache:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        Artisan::call('optimize:clear');
        return redirect()->back()->with('success', 'Cache Clear Successfully');
    })->name('config.cache');

    // ==================== SMART OLT ====================
    Route::prefix('smartolt')->group(function () {
        Route::get('/', [SmartOltController::class, 'index'])->name('smartolt.index');
        Route::post('/store', [SmartOltController::class, 'store'])->name('smartolt.store');
    });

    // ==================== TR069 / GenieACS ====================
    Route::prefix('devices')->group(function () {
        Route::get('/', [GenieACSController::class, 'index'])->name('devices.index');
        Route::get('/device/{deviceId}', [GenieACSController::class, 'show'])->name('devices.show');
        Route::post('/device/{deviceId}/reboot', [GenieACSController::class, 'reboot'])->name('devices.reboot');
        Route::post('/device/{deviceId}/reset', [GenieACSController::class, 'factoryReset'])->name('devices.reset');
        Route::post('/device/{deviceId}/refresh', [GenieACSController::class, 'refresh'])->name('devices.refresh');
        Route::delete('/device/{deviceId}', [GenieACSController::class, 'delete'])->name('devices.delete');
        Route::post('/device/{deviceId}/tags', [GenieACSController::class, 'addTag'])->name('devices.tags.add');
        Route::delete('/device/{deviceId}/tags/{tag}', [GenieACSController::class, 'deleteTag'])->name('devices.tags.delete');
        Route::post('/firmware', [GenieACSController::class, 'firmwareUpload'])->name('firmware.upload');
    });

    // ==================== ROUTER SETUP WIZARD ====================
    Route::get('/nas/{nas}/wizard/download-setup', [RouterSetupController::class, 'downloadInitialSetup'])->name('nas.wizard.download-setup');
    Route::post('/nas/{nas}/wizard/queue-config', [RouterSetupController::class, 'queueConfiguration'])->name('nas.wizard.queue-config');
    Route::get('/nas/{nas}/wizard/task-status', [RouterSetupController::class, 'getTaskStatus'])->name('nas.wizard.task-status');

    // ==================== NETPOINTS ====================
    Route::prefix('netpoints')->name('netpoints.')->group(function () {
        Route::get('/', [NetPointsController::class, 'index'])->name('index');
        Route::get('/settings', [NetPointsController::class, 'settings'])->name('settings');
        Route::post('/settings', [NetPointsController::class, 'updateSettings'])->name('settings.update');
        Route::post('/package-rules', [NetPointsController::class, 'updatePackageRules'])->name('package-rules.update');
        Route::post('/leaderboard-prizes', [NetPointsController::class, 'updateLeaderboardPrizes'])->name('leaderboard-prizes.update');
        Route::get('/rewards', [NetPointsController::class, 'rewards'])->name('rewards');
        Route::post('/rewards', [NetPointsController::class, 'storeReward'])->name('rewards.store');
        Route::put('/rewards/{id}', [NetPointsController::class, 'updateReward'])->name('rewards.update');
        Route::delete('/rewards/{id}', [NetPointsController::class, 'deleteReward'])->name('rewards.delete');
        Route::get('/leaderboard', [NetPointsController::class, 'leaderboard'])->name('leaderboard');
        Route::get('/customer/{customerId}', [NetPointsController::class, 'customerPoints'])->name('customer');
        Route::post('/customer/{customerId}/award', [NetPointsController::class, 'awardPoints'])->name('customer.award');
        Route::post('/customer/{customerId}/redeem', [NetPointsController::class, 'redeemForCustomer'])->name('customer.redeem');
        Route::post('/customer/{customerId}/referral', [NetPointsController::class, 'applyReferralCode'])->name('customer.referral');
    });

    // ==================== CAPTIVE PORTAL BRANDING ====================
    Route::prefix('captive-branding')->name('captive-branding.')->group(function () {
        Route::get('/', [CaptivePortalBrandingController::class, 'index'])->name('index');
        Route::post('/', [CaptivePortalBrandingController::class, 'store'])->name('store');
        Route::post('/preview', [CaptivePortalBrandingController::class, 'preview'])->name('preview');
        Route::post('/reset', [CaptivePortalBrandingController::class, 'reset'])->name('reset');
        Route::delete('/logo', [CaptivePortalBrandingController::class, 'removeLogo'])->name('remove-logo');
        Route::delete('/background', [CaptivePortalBrandingController::class, 'removeBackground'])->name('remove-background');
    });

    // ==================== CAPTIVE ADS ====================
    Route::resource('captive-ads', CaptiveAdController::class);
    Route::post('captive-ads/{captiveAd}/toggle-status', [CaptiveAdController::class, 'toggleStatus'])->name('captive-ads.toggle-status');

    // ==================== HORIZON ====================
    Horizon::auth(function ($request) {
        return auth()->check() && auth()->user()->type === 'super admin' && !isDemoUser();
    });

}); // End of protected routes

/*
|--------------------------------------------------------------------------
| Public API Routes (Captive Portal)
|--------------------------------------------------------------------------
*/
Route::prefix('api/netpoints')->group(function () {
    Route::get('/rewards', [NetPointsController::class, 'getAvailableRewards']);
    Route::post('/redeem', [NetPointsController::class, 'apiRedeem']);
    Route::post('/apply-referral', [NetPointsController::class, 'apiApplyReferral']);
    Route::get('/customer-summary', [NetPointsController::class, 'apiCustomerSummary']);
    Route::get('/leaderboard', [NetPointsController::class, 'apiLeaderboard']);
});

/*
|--------------------------------------------------------------------------
| Webhooks (Public, No CSRF)
|--------------------------------------------------------------------------
*/
Route::post('/webhooks/paystack', [CaptivePortalController::class, 'handlePaystackWebhook'])
    ->name('paystack.webhook')
    ->withoutMiddleware(['web', 'csrf']);

Route::post('/webhooks/mpesa/checkout', [CheckoutController::class, 'handleMpesaCallback'])
    ->name('checkout.mpesa.webhook')
    ->withoutMiddleware(['web', 'csrf']);