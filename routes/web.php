<?php

use App\Http\Controllers\CvController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::livewire('/jobs', 'pages::jobs.index')->name('jobs.index');
Route::livewire('/jobs/{job}', 'pages::jobs.show')->name('jobs.show');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified', 'role:candidate'])->group(function () {
    Route::livewire('candidate/dashboard', 'pages::candidate.dashboard')->name('candidate.dashboard');

    Route::post('profile/cv', [CvController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('cv.store');
});

Route::middleware(['auth', 'verified', 'role:employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::livewire('dashboard', 'pages::employer.dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
