<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectRecordController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Settings\DataController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\TokenController;
use App\Http\Controllers\Settings\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
    Route::get('/search', SearchController::class)->middleware('throttle:120,1')->name('search');
    Route::view('/docs', 'docs')->name('docs');

    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('/notes/{note}/toggle', [NoteController::class, 'toggle'])->name('notes.toggle');

    Route::resource('projects', ProjectController::class)->scoped(['project' => 'slug']);

    Route::prefix('/projects/{project:slug}')->name('projects.')->group(function () {
        Route::post('/favorite', [ProjectController::class, 'favorite'])->name('favorite');
        Route::post('/deployed', [ProjectController::class, 'deployed'])->name('deployed');
        Route::post('/check', [ProjectController::class, 'check'])->middleware('throttle:10,1')->name('check');

        Route::post('/{type}', [ProjectRecordController::class, 'store'])->name('records.store');
        Route::put('/{type}/{record}', [ProjectRecordController::class, 'update'])->whereNumber('record')->name('records.update');
        Route::delete('/{type}/{record}', [ProjectRecordController::class, 'destroy'])->whereNumber('record')->name('records.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('profile.destroy');

    Route::prefix('/settings')->name('settings.')->group(function () {
        Route::get('/data', [DataController::class, 'show'])->name('data');
        Route::post('/data/import', [DataController::class, 'import'])->middleware('throttle:10,1')->name('data.import');
        Route::get('/data/projects.json', [ExportController::class, 'json'])->name('data.json');
        Route::get('/data/projects.csv', [ExportController::class, 'csv'])->name('data.csv');

        // Anything that can grant or keep access asks for the password again.
        Route::middleware('password.confirm')->group(function () {
            Route::get('/security', [SecurityController::class, 'show'])->name('security');
            Route::delete('/security/sessions', [SecurityController::class, 'destroyOtherSessions'])->name('sessions.destroy-others');
            Route::delete('/security/sessions/{key}', [SecurityController::class, 'destroySession'])->name('sessions.destroy');

            Route::post('/security/two-factor', [TwoFactorController::class, 'store'])->name('two-factor.store');
            Route::post('/security/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
            Route::post('/security/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');
            Route::delete('/security/two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');

            Route::get('/tokens', [TokenController::class, 'index'])->name('tokens');
            Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:10,1')->name('tokens.store');
            Route::delete('/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
        });
    });
});

require __DIR__.'/auth.php';
