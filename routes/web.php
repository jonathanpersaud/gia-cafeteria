<?php

use App\Http\Controllers\Auth\CounterLoginController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Counter\CounterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Vendor\TopUpController;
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
    Route::get('/details/{metric}', [DashboardController::class, 'detail'])
        ->middleware('role:super_admin,vendor_manager')->name('kpi');

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');
    });

    Route::middleware('role:health_clinic')->prefix('clinic')->name('clinic.')->group(function () {
        Route::get('/', [DashboardController::class, 'clinic'])->name('dashboard');
    });

    Route::middleware('role:vendor_manager')->prefix('vendor')->name('vendor.')->group(function () {
        Route::get('/', [DashboardController::class, 'vendor'])->name('dashboard');
        Route::get('/top-ups', [TopUpController::class, 'create'])->name('top-ups.create');
        Route::post('/top-ups', [TopUpController::class, 'store'])->name('top-ups.store');
        Route::get('/top-ups/receipt', [TopUpController::class, 'receipt'])->name('top-ups.receipt');
    });

    Route::middleware('role:counter_staff')->prefix('counter')->name('counter.')->group(function () {
        Route::get('/', [CounterController::class, 'show'])->name('home');
        Route::post('/start', [CounterController::class, 'start'])->name('start');
        Route::post('/select', [CounterController::class, 'select'])->name('select');
        Route::post('/add', [CounterController::class, 'add'])->name('add');
        Route::post('/remove', [CounterController::class, 'remove'])->name('remove');
        Route::post('/confirm', [CounterController::class, 'confirm'])->name('confirm');
        Route::post('/same', [CounterController::class, 'same'])->name('same');
        Route::post('/next', [CounterController::class, 'next'])->name('next');
    });
});
