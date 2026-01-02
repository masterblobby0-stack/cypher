<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\Paginator;
use App\Helpers\CustomHelper;


class AppServiceProvider extends ServiceProvider
{
  /**
   * Register any application services.
   */
  public function register(): void
  {
    // Define auth/app base URLs for cross-subdomain redirects
    if (!defined('AUTH_BASE_URL')) {
        define('AUTH_BASE_URL', 'https://auth.radiaxisp.com');
    }
    if (!defined('APP_BASE_URL')) {
        define('APP_BASE_URL', 'https://app.radiaxisp.com');
    }
  }

  /**
   * Bootstrap any application services.
   */
  public function boot(): void
  {
    // Force HTTPS in production
    if (app()->environment('production')) {
        URL::forceScheme('https');
    }
    
    // Define domains that should use HTTPS
    $httpsHosts = [
        'app.radiaxisp.com',
        'crm.radiaxisp.com',
        'hotspot.radiaxisp.com',  
        'auth.radiaxisp.com',
'demo.radiaxisp.com',
    ];
    
    // Define domains that should use HTTP
    $httpHosts = [
        'redirect.radiaxisp.com',
    ];
    
    $host = request()->getHost();
    
    if (in_array($host, $httpsHosts)) {
        URL::forceScheme('https');
    } elseif (in_array($host, $httpHosts)) {
        URL::forceScheme('http');
    }
    
    Paginator::defaultView('vendor.pagination.trezo');

    Vite::useStyleTagAttributes(function (?string $src, string $url, ?array $chunk, ?array $manifest) {
      if ($src !== null) {
        return [
          'class' => preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?core)-?.*/i", $src) ? 'template-customizer-core-css' :
                    (preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?theme)-?.*/i", $src) ? 'template-customizer-theme-css' : '')
        ];
      }  
      return [];  
    });

    // Preload payment gateway settings for common users
    try {
      if (!app()->runningInConsole()) {
        $activeUserIds = DB::table('users')
          ->whereNotNull('payment_settings')
          ->orderBy('id')
          ->limit(5)
          ->pluck('id');

        foreach ($activeUserIds as $userId) {
          CustomHelper::getOptimizedPaymentGateway($userId, 'Hotspot');
          CustomHelper::getOptimizedPaymentGateway($userId, 'PPPoE');
        }
      }
    } catch (\Exception $e) {
      // Don't let this break application boot
    }
  }
}