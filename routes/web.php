<?php

use App\Http\Controllers\CallLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriveController;
use App\Http\Controllers\RecordingController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth'])->group(function (): void {
    Route::get('drive/select', [DriveController::class, 'index'])->name('drive.select');
    Route::post('drive/select', [DriveController::class, 'store'])->name('drive.store');

    Route::middleware(['drive.selected'])->group(function (): void {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('drive/refresh', [DriveController::class, 'refresh'])->name('drive.refresh');
        Route::get('api/calls', [CallLogController::class, 'index'])->name('calls.index');
        Route::get('api/stats', [CallLogController::class, 'stats'])->name('calls.stats');
        Route::get('recordings/{filename}', [RecordingController::class, 'stream'])->name('recordings.stream');
    });
});

require __DIR__.'/settings.php';
