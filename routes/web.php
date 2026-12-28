<?php

declare(strict_types=1);

use App\Http\Controllers\IncidentCommentController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/incidents');

Route::controller(LoginController::class)->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', 'create')->name('login');
        Route::post('/login', 'store')->middleware('throttle:login')->name('login.store');
    });
    Route::post('/logout', 'destroy')->middleware('auth')->name('logout');
});

Route::middleware('auth')->group(function (): void {
    Route::controller(IncidentController::class)->group(function (): void {
        Route::get('/incidents', 'index')->name('incidents.index');
        Route::post('/incidents', 'store')->name('incidents.store');
        Route::get('/incidents/{incident}', 'show')->whereNumber('incident')->name('incidents.show');
        Route::patch('/incidents/{incident}/status', 'updateStatus')->whereNumber('incident')->name('incidents.status.update');
    });

    Route::post('/incidents/{incident}/comments', [IncidentCommentController::class, 'store'])
        ->whereNumber('incident')
        ->name('incidents.comments.store');
});
