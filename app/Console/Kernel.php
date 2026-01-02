<?php

namespace App\Console;

use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule($schedule): void
    {
        // Scheduling handled in bootstrap/app.php
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
    }
}
