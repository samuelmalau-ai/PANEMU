<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\CheckoutService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(CheckoutService::class)->expireDueCheckouts())
    ->name('expire-checkouts')
    ->everyMinute()
    ->withoutOverlapping();
