<?php

use App\Http\Controllers\Auth\CounterLoginController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [StaffLoginController::class, 'create'])->name('login');
    Route::post('/login', [StaffLoginController::class, 'store'])->name('login.store');
    Route::get('/login/code', [StaffLoginController::class, 'showCode'])->name('login.code');
    Route::post('/login/code', [StaffLoginController::class, 'verifyCode'])->name('login.code.verify');

    Route::get('/counter/login', [CounterLoginController::class, 'create'])->name('counter.login');
    Route::post('/counter/login', [CounterLoginController::class, 'store'])->name('counter.login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::post('/logout', [StaffLoginController::class, 'destroy'])->name('logout');

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');
    });

    Route::middleware('role:health_clinic')->prefix('clinic')->name('clinic.')->group(function () {
        Route::get('/', [DashboardController::class, 'clinic'])->name('dashboard');
    });

    Route::middleware('role:vendor_manager')->prefix('vendor')->name('vendor.')->group(function () {
        Route::get('/', [DashboardController::class, 'vendor'])->name('dashboard');
    });

    Route::middleware('role:counter_staff')->prefix('counter')->name('counter.')->group(function () {
        Route::get('/', [DashboardController::class, 'counter'])->name('home');
    });
});
