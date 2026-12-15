<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\AccessLogController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\LabelController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Auth\CounterLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Counter\CounterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Records\BulkUploadController;
use App\Http\Controllers\Records\FamilyController;
use App\Http\Controllers\Records\ParentMessageController;
use App\Http\Controllers\Records\StudentController;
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
    Route::get('/details/{metric}', [DashboardController::class, 'detail'])
        ->middleware('role:super_admin,vendor_manager')->name('kpi');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.update');

    // Student photos: every signed-in role, including the counter card.
    Route::get('/students/{student}/photo', [StudentController::class, 'photo'])->name('students.photo');

    // Student and family records. Create/edit/archive/delete: GIA Super Admin only.
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('/students/{student}/archive', [StudentController::class, 'archive'])->name('students.archive');
        Route::post('/students/{student}/withdraw', [StudentController::class, 'withdraw'])->name('students.withdraw');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::get('/family-code', [StudentController::class, 'suggestFamilyCode'])->name('families.suggest-code');
        Route::get('/families/create', [FamilyController::class, 'create'])->name('families.create');
        Route::post('/families', [FamilyController::class, 'store'])->name('families.store');
        Route::get('/families/{family}/edit', [FamilyController::class, 'edit'])->name('families.edit');
        Route::put('/families/{family}', [FamilyController::class, 'update'])->name('families.update');
        Route::post('/families/{family}/archive', [FamilyController::class, 'archive'])->name('families.archive');
        Route::delete('/families/{family}', [FamilyController::class, 'destroy'])->name('families.destroy');
    });

    Route::middleware('role:super_admin,health_clinic,vendor_manager')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::put('/students/{student}/notes', [StudentController::class, 'updateNotes'])->name('students.notes');
        Route::post('/students/{student}/photo', [StudentController::class, 'uploadPhoto'])->name('students.photo.store');
        Route::delete('/students/{student}/photo', [StudentController::class, 'deletePhoto'])->name('students.photo.destroy');
        Route::get('/families', [FamilyController::class, 'index'])->name('families.index');
        Route::get('/families/{family}', [FamilyController::class, 'show'])->name('families.show');
    });

    // Bulk upload: students CSV (admin), photos (admin and clinic); the controller checks which.
    Route::middleware('role:super_admin,health_clinic')->prefix('bulk-upload')->name('bulk.')->group(function () {
        Route::get('/', [BulkUploadController::class, 'index'])->name('index');
        Route::get('/template.csv', [BulkUploadController::class, 'template'])->name('template');
        Route::post('/students/preview', [BulkUploadController::class, 'preview'])->name('preview');
        Route::post('/students/import', [BulkUploadController::class, 'import'])->name('import');
        Route::post('/students/cancel', [BulkUploadController::class, 'cancel'])->name('cancel');
        Route::post('/photos', [BulkUploadController::class, 'photos'])->name('photos');
    });

    Route::middleware('role:super_admin,vendor_manager')->group(function () {
        Route::get('/messages', [ParentMessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{message}', [ParentMessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{message}/resend', [ParentMessageController::class, 'resend'])->middleware('throttle:30,1')->name('messages.resend');
    });

    Route::middleware('role:super_admin')->group(function () {
        Route::get('/labels', [LabelController::class, 'index'])->name('labels.index');
        Route::get('/labels/sheet', [LabelController::class, 'sheet'])->name('labels.sheet');
        Route::post('/labels/issued', [LabelController::class, 'markIssued'])->name('labels.issued');
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-email', [SettingsController::class, 'testEmail'])->middleware('throttle:5,1')->name('settings.test-email');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log');
    });

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/create', [VendorController::class, 'create'])->name('vendors.create');
        Route::post('/vendors', [VendorController::class, 'store'])->name('vendors.store');
        Route::get('/vendors/{vendor}/edit', [VendorController::class, 'edit'])->name('vendors.edit');
        Route::put('/vendors/{vendor}', [VendorController::class, 'update'])->name('vendors.update');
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
