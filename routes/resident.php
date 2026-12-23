<?php

use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\Warga\ResidentAnnouncementController;
use App\Http\Controllers\Warga\ResidentExpenseController;
use App\Http\Controllers\Warga\ResidentPaymentController;
use App\Http\Controllers\Warga\ResidentYearlyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'resident'])->group(function () {
    Route::get('/pembayaran', [ResidentPaymentController::class, 'index'])->name('pembayaran.index');
    Route::get('/pembayaran/ekspor', [ResidentPaymentController::class, 'export'])->name('pembayaran.export');
    Route::get('/pengeluaran-rt', ResidentExpenseController::class)->name('pengeluaran-rt.index');
    Route::get('/pembayaran-tahunan', ResidentYearlyController::class)->name('pembayaran.tahunan');
    Route::get('/info-rt', ResidentAnnouncementController::class)->name('info-rt.index');

    Route::get('/saran', [FeedbackController::class, 'residentIndex'])->name('saran.index');
    Route::post('/saran', [FeedbackController::class, 'residentStore'])->name('saran.store');

    Route::post('/pembayaran/{payment}/cash', [ResidentPaymentController::class, 'selectCash'])->name('pembayaran.cash');
    Route::post('/pembayaran/{payment}/transfer', [ResidentPaymentController::class, 'submitTransfer'])->name('pembayaran.transfer');
    Route::get('/pembayaran/{payment}/invoice', [ResidentPaymentController::class, 'invoice'])->name('pembayaran.invoice');
});
