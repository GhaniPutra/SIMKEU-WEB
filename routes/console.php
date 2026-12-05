<?php

use App\Models\Event;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('notifications:prune')->daily();
Schedule::command('stock:close-employee-balances')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(10);

Artisan::command('events:deactivate-expired', function () {
    $count = Event::withoutGlobalScopes()
        ->where('status', 'active')
        ->whereDate('end_date', '<', today())
        ->update(['status' => 'inactive']);

    $this->info("{$count} event kedaluwarsa dinonaktifkan.");
})->purpose('Menonaktifkan event yang masa berlakunya sudah berakhir');

Schedule::command('events:deactivate-expired')->dailyAt('00:05')->timezone(config('app.timezone'));

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
