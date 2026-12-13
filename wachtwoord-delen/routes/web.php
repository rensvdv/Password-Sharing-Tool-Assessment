<?php

use App\Http\Controllers\SecretController;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware([SecurityHeaders::class, 'throttle:60,1'])->controller(SecretController::class)->group(function () {
    Route::get('/', 'create')->name('secrets.create');
    Route::post('/secrets', 'store')->name('secrets.store');
    Route::get('/s/{token}', 'show')->name('secrets.show');
    Route::post('/s/{token}', 'reveal')->name('secrets.reveal');
});
