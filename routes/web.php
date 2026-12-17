<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\PublicCashTransactionExportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/laporan/transaksi/ekspor', PublicCashTransactionExportController::class)
    ->name('laporan.transaksi.export');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/akun', [ProfileController::class, 'edit'])->name('akun.edit');
    Route::put('/akun', [ProfileController::class, 'update'])->name('akun.update');
    Route::put('/akun/kata-sandi', [ProfileController::class, 'updatePassword'])->name('akun.password.update');

    Route::get('/laporan/arus-kas', [ReportController::class, 'cashFlow'])->name('laporan.arus-kas');
    Route::get('/laporan/bulanan/pdf', MonthlyReportController::class)->name('laporan.bulanan');
});

require __DIR__.'/admin.php';
require __DIR__.'/resident.php';
