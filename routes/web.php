<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobListingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/jobs', [JobListingController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{jobListing}', [JobListingController::class, 'show'])->name('jobs.show');
    Route::put('/jobs/{jobListing}/cover-letter', [JobListingController::class, 'updateCoverLetter'])->name('jobs.cover-letter');
    Route::post('/jobs/{jobListing}/approve', [JobListingController::class, 'approve'])->name('jobs.approve');
    Route::post('/jobs/{jobListing}/decline', [JobListingController::class, 'decline'])->name('jobs.decline');
    Route::post('/jobs/{jobListing}/send', [ApplicationController::class, 'send'])->name('jobs.send');
    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/{jobListing}/mark-applied', [ApplicationController::class, 'markApplied'])->name('applications.mark');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [ProfileController::class, 'password'])->name('password.update');
    Route::post('/cv', [ProfileController::class, 'uploadCv'])->name('cv.store');
    Route::get('/cv', [ProfileController::class, 'downloadCv'])->name('cv.download');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/runs', [RunController::class, 'index'])->name('runs.index');
    Route::post('/runs', [RunController::class, 'store'])->name('runs.store');
});

Route::middleware('throttle:approvals')->group(function () {
    Route::get('/approvals/{approval}/confirm', [ApprovalController::class, 'confirm'])
        ->middleware('signed')
        ->name('approvals.confirm');
    Route::post('/approvals/{approval}', [ApprovalController::class, 'decide'])
        ->middleware('signed')
        ->name('approvals.decide');
});
