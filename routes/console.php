<?php

use App\Console\Commands\CheckOfflineRouters;
use App\Console\Commands\PruneRouterMetrics;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(CheckOfflineRouters::class)->everyMinute();
Schedule::command(PruneRouterMetrics::class)->daily();
