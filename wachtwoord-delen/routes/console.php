<?php

use App\Models\Secret;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('secrets:prune', function () {
    $count = Secret::expired()->delete();
    $this->info("Verlopen links gewist: {$count}");
})->purpose('Wis verlopen wachtwoordlinks');

Schedule::command('secrets:prune')->everyFiveMinutes();
