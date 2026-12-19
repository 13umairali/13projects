<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (class_exists(\Illuminate\Support\Facades\Schedule::class)) {
    \Illuminate\Support\Facades\Schedule::command('Dahiinn:attendance-close')->dailyAt('03:30');
}
