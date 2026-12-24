<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
| Stateless public routes: no session, no cookies, no authentication.
*/

Route::get('/health', HealthController::class)->name('health');
