<?php

use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\Admin\AdminPaymentExportController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ArrearsController;
use App\Http\Controllers\Admin\BillListController;
use App\Http\Controllers\Admin\DueController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\IncomeController;
use App\Http\Controllers\Admin\PaymentConfirmationController;
use App\Http\Controllers\Admin\RegistrationApprovalController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/persetujuan', [RegistrationApprovalController::class, 'index'])->name('persetujuan.index');
    Route::post('/persetujuan/{user}/setujui', [RegistrationApprovalController::class, 'approve'])->name('persetujuan.approve');

    Route::get('/warga/pembayaran/ekspor', AdminPaymentExportController::class)->name('warga.pembayaran.export');
    Route::resource('warga', ResidentController::class)
        ->parameters(['warga' => 'resident'])
        ->except(['show', 'destroy']);

    Route::get('/transaksi', [TransactionController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/create', [TransactionController::class, 'create'])->name('transaksi.create');
    Route::post('/transaksi', [TransactionController::class, 'store'])->name('transaksi.store');
    Route::get('/transaksi/ekspor', [TransactionController::class, 'export'])->name('transaksi.export');

    Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('pengeluaran.index');
    Route::get('/pengeluaran/create', [ExpenseController::class, 'create'])->name('pengeluaran.create');
    Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('pengeluaran.store');
    Route::get('/pengeluaran/ekspor', [ExpenseController::class, 'export'])->name('pengeluaran.export');
    Route::get('/pengeluaran/{expense}/ubah', [ExpenseController::class, 'edit'])->name('pengeluaran.edit');
    Route::put('/pengeluaran/{expense}', [ExpenseController::class, 'update'])->name('pengeluaran.update');
    Route::delete('/pengeluaran/{expense}', [ExpenseController::class, 'destroy'])->name('pengeluaran.destroy');

    Route::get('/konfirmasi-pembayaran', [PaymentConfirmationController::class, 'index'])->name('konfirmasi-pembayaran.index');
    Route::post('/konfirmasi-pembayaran/{payment}', [PaymentConfirmationController::class, 'confirm'])->name('konfirmasi-pembayaran.confirm');
    Route::post('/konfirmasi-pembayaran/{payment}/tolak', [PaymentConfirmationController::class, 'reject'])->name('konfirmasi-pembayaran.reject');

    Route::get('/pemasukan', [IncomeController::class, 'index'])->name('pemasukan.index');
    Route::get('/pemasukan/create', [IncomeController::class, 'create'])->name('pemasukan.create');
    Route::post('/pemasukan', [IncomeController::class, 'store'])->name('pemasukan.store');
    Route::get('/pemasukan/{income}/ubah', [IncomeController::class, 'edit'])->name('pemasukan.edit');
    Route::put('/pemasukan/{income}', [IncomeController::class, 'update'])->name('pemasukan.update');
    Route::delete('/pemasukan/{income}', [IncomeController::class, 'destroy'])->name('pemasukan.destroy');

    Route::get('/tunggakan', ArrearsController::class)->name('tunggakan.index');

    Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('pengumuman.index');
    Route::get('/pengumuman/create', [AnnouncementController::class, 'create'])->name('pengumuman.create');
    Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('pengumuman.store');
    Route::get('/pengumuman/{announcement}/ubah', [AnnouncementController::class, 'edit'])->name('pengumuman.edit');
    Route::put('/pengumuman/{announcement}', [AnnouncementController::class, 'update'])->name('pengumuman.update');
    Route::delete('/pengumuman/{announcement}', [AnnouncementController::class, 'destroy'])->name('pengumuman.destroy');

    Route::get('/masukan', [FeedbackController::class, 'adminIndex'])->name('masukan.index');
    Route::post('/masukan/{feedback}/balas', [FeedbackController::class, 'reply'])->name('masukan.reply');

    Route::get('/iuran', [DueController::class, 'index'])->name('iuran.index');
    Route::get('/iuran/{due}/ubah', [DueController::class, 'edit'])->name('iuran.edit');
    Route::put('/iuran/{due}', [DueController::class, 'update'])->name('iuran.update');
    Route::delete('/iuran/{due}', [DueController::class, 'destroy'])->name('iuran.destroy');
    Route::get('/tagihan', BillListController::class)->name('tagihan.index');
});
