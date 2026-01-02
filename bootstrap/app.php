<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\XSS;
use App\Http\Middleware\FilterRequest;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        using: function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->domain('auth.radiaxisp.com')
                ->group(base_path('routes/auth.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'demo' => \App\Http\Middleware\DemoMode::class,
            'check.force.logout' => \App\Http\Middleware\CheckForceLogout::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\TrackUserActivity::class,
            LocaleMiddleware::class,
            XSS::class,
            FilterRequest::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        // CUSTOMER MANAGEMENT (Every Minute)
        $schedule->command('customer:checkexpiry')->everyMinute()->withoutOverlapping(60)->runInBackground();
        $schedule->command('customer:checkdata')->everyMinute()->withoutOverlapping()->runInBackground();

        // SPEED & FUP MANAGEMENT (Every 5 Minutes)
        $schedule->command('speeds:process-offpeak')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
        $schedule->command('customers:manage-speeds')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
        $schedule->command('fup:process')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
        $schedule->command('data:sync-usage')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
        $schedule->command('payment:prewarm-cache')->everyFiveMinutes()->withoutOverlapping(60);

        // USAGE & DATA SYNC (Every 10 Minutes)
        $schedule->command('usage:update-incremental')->everyTenMinutes()->withoutOverlapping(60);

        // DAILY TASKS
        $schedule->command('app:customer-expired')->dailyAt('00:00')->withoutOverlapping(60);
        $schedule->command('analytics:aggregate')->dailyAt('01:00')->withoutOverlapping();
        $schedule->command('analytics:update-actuals')->dailyAt('02:00')->withoutOverlapping();
        $schedule->command('app:customer-reminder')->dailyAt('07:00')->withoutOverlapping(60);

        // Demo reset
        $schedule->command('demo:reset --force')
            ->dailyAt('03:00')
            ->when(fn() => config('app.demo_mode', false))
            ->runInBackground()
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
