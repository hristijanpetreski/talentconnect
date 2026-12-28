<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\CvDownloadController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employer\ApplicationController as EmployerApplicationController;
use App\Http\Controllers\Employer\JobController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::livewire('/jobs', 'pages::jobs.index')->name('jobs.index');
Route::livewire('/jobs/{job}', 'pages::jobs.show')->name('jobs.show');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified', 'role:candidate'])->group(function () {
    Route::livewire('candidate/dashboard', 'pages::candidate.dashboard')->name('candidate.dashboard');

    Route::post('jobs/{job}/apply', [ApplicationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('applications.store');
    Route::livewire('my-applications', 'pages::candidate.my-applications')->name('applications.mine');
    Route::patch('applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])
        ->name('applications.withdraw');

    Route::post('profile/cv', [CvController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('cv.store');
});

Route::middleware(['auth', 'verified', 'role:employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::livewire('dashboard', 'pages::employer.dashboard')->name('dashboard');
    Route::livewire('jobs/create', 'pages::employer.job-form')->name('jobs.create');
    Route::post('jobs', [JobController::class, 'store'])->name('jobs.store');
    Route::livewire('jobs/{job}/edit', 'pages::employer.job-form')->name('jobs.edit');
    Route::put('jobs/{job}', [JobController::class, 'update'])->name('jobs.update');
    Route::patch('jobs/{job}/close', [JobController::class, 'close'])->name('jobs.close');
    Route::patch('jobs/{job}/reopen', [JobController::class, 'reopen'])->name('jobs.reopen');
    Route::delete('jobs/{job}', [JobController::class, 'archive'])->name('jobs.archive');
    Route::patch('jobs/{job}/restore', [JobController::class, 'restore'])->withTrashed()->name('jobs.restore');
    Route::livewire('jobs/{job}/applications', 'pages::employer.applications')->name('applications.index');
    Route::livewire('applications/{application}', 'pages::employer.application')->name('applications.show');
    Route::patch('applications/{application}/status', [EmployerApplicationController::class, 'updateStatus'])
        ->middleware('throttle:10,1')
        ->name('applications.status');
});

Route::get('applications/{application}/cv', CvDownloadController::class)
    ->middleware(['auth', 'verified'])
    ->name('applications.cv');

require __DIR__.'/settings.php';
