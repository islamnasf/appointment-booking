<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyAppointmentsController;
use App\Livewire\Admin\BookingBoard;
use App\Livewire\Admin\ServiceManager;
use App\Livewire\BookingWizard;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/book', BookingWizard::class)->name('book');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/my-appointments', [MyAppointmentsController::class, 'index'])->name('my-appointments');
    Route::post('/my-appointments/{appointment}/cancel', [MyAppointmentsController::class, 'cancel'])
        ->name('my-appointments.cancel');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', BookingBoard::class)->name('admin.dashboard');
    Route::get('/services', ServiceManager::class)->name('admin.services');
});
