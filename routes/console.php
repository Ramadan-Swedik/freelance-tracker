<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('invoices:mark-overdue')->dailyAt('00:00');
Schedule::command('invoices:purge-abandoned-drafts')->dailyAt('00:00');
Schedule::command('db:backup')->dailyAt('01:00');
