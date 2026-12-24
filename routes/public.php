<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

/*
| Stateless public routes: no session, no cookies, no authentication.
*/

Route::get('/health', HealthController::class)->name('health');

Route::middleware('throttle:120,1')->controller(PublicPageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/status', 'status')->name('status');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
});
