<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\AccessLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Auth\CounterLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Counter\CounterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Vendor\CashUpController;
use App\Http\Controllers\Vendor\HoldController;
use App\Http\Controllers\Vendor\QuickSaleItemController;
use App\Http\Controllers\Vendor\ReportController;
use App\Http\Controllers\Vendor\TopUpController;
use App\Http\Controllers\Vendor\TransferController;
use App\Http\Controllers\Vendor\VoidController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [StaffLoginController::class, 'create'])->name('login');
    Route::post('/login', [StaffLoginController::class, 'store'])->name('login.store');
    Route::get('/login/code', [StaffLoginController::class, 'showCode'])->name('login.code');
    Route::post('/login/code', [StaffLoginController::class, 'verifyCode'])->name('login.code.verify');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.store');

    Route::get('/counter/login', [CounterLoginController::class, 'create'])->name('counter.login');
    Route::post('/counter/login', [CounterLoginController::class, 'store'])->name('counter.login.store');
});

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::post('/logout', [StaffLoginController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/vendors', [VendorController::class, 'store'])->name('vendors.store');
        Route::get('/access-log', [AccessLogController::class, 'index'])->name('access-log');
    });

    Route::middleware('role:health_clinic')->prefix('clinic')->name('clinic.')->group(function () {
        Route::get('/', [DashboardController::class, 'clinic'])->name('dashboard');
    });

    Route::middleware('role:vendor_manager')->prefix('vendor')->name('vendor.')->group(function () {
        Route::get('/', [DashboardController::class, 'vendor'])->name('dashboard');
        Route::get('/top-ups', [TopUpController::class, 'create'])->name('top-ups.create');
        Route::post('/top-ups', [TopUpController::class, 'store'])->name('top-ups.store');
        Route::get('/top-ups/receipt', [TopUpController::class, 'receipt'])->name('top-ups.receipt');
        Route::get('/voids', [VoidController::class, 'index'])->name('voids.index');
        Route::post('/voids/{voidRequest}/approve', [VoidController::class, 'approve'])->name('voids.approve');
        Route::post('/voids/{voidRequest}/reject', [VoidController::class, 'reject'])->name('voids.reject');
        Route::get('/holds', [HoldController::class, 'index'])->name('holds.index');
        Route::post('/holds/{student}', [HoldController::class, 'store'])->name('holds.store');
        Route::delete('/holds/{student}', [HoldController::class, 'destroy'])->name('holds.destroy');
        Route::get('/transfer', [TransferController::class, 'create'])->name('transfer.create');
        Route::post('/transfer', [TransferController::class, 'store'])->name('transfer.store');
        Route::get('/cash-up', [CashUpController::class, 'show'])->name('cash-up.show');
        Route::post('/cash-up', [CashUpController::class, 'store'])->name('cash-up.store');
        Route::get('/quick-sale', [QuickSaleItemController::class, 'index'])->name('quick-sale.index');
        Route::post('/quick-sale', [QuickSaleItemController::class, 'store'])->name('quick-sale.store');
        Route::put('/quick-sale/{item}', [QuickSaleItemController::class, 'update'])->name('quick-sale.update');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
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
        Route::get('/recent', [CounterController::class, 'recent'])->name('recent');
        Route::post('/recent/{entry}/void', [CounterController::class, 'requestVoid'])->name('void-request');
    });
});
