<?php

use Illuminate\Support\Facades\Route;
use Modules\Donation\App\Http\Controllers\Admin\DonationAdminController;
use Modules\Donation\App\Http\Controllers\Admin\WalletAdminController;

Route::middleware('admin.permission:donations.view')->group(function () {
    Route::get('donations', [DonationAdminController::class, 'index'])->name('donations.index');
    Route::get('donations/export', [DonationAdminController::class, 'export'])->name('donations.export');
    Route::get('donations/{donation}/receipt', [DonationAdminController::class, 'receipt'])->name('donations.receipt');
    Route::get('donations/{donation}', [DonationAdminController::class, 'show'])->name('donations.show');
});

// Saku Kebaikan memakai izin payouts.*: pekerjaannya sama dengan pencairan
// lembaga dan ditangani peran keuangan yang sama.
Route::middleware('admin.permission:payouts.view,payouts.manage')->group(function () {
    Route::get('saku', [WalletAdminController::class, 'index'])->name('wallet.index');
    Route::get('saku/penarikan/{withdrawal}/bukti', [WalletAdminController::class, 'downloadEvidence'])->whereUuid('withdrawal')->name('wallet.evidence.download');
});

Route::middleware('admin.permission:payouts.manage')->group(function () {
    Route::post('saku/rekening/{bankAccount}/verifikasi', [WalletAdminController::class, 'verifyAccount'])->name('wallet.accounts.verify');
    Route::post('saku/rekening/{bankAccount}/tolak', [WalletAdminController::class, 'rejectAccount'])->name('wallet.accounts.reject');
    Route::post('saku/penarikan/{withdrawal}/setujui', [WalletAdminController::class, 'approve'])->name('wallet.withdrawals.approve');
    Route::post('saku/penarikan/{withdrawal}/tolak', [WalletAdminController::class, 'reject'])->name('wallet.withdrawals.reject');
    Route::post('saku/penarikan/{withdrawal}/lunas', [WalletAdminController::class, 'markPaid'])->name('wallet.withdrawals.paid');
    Route::post('saku/penarikan/{withdrawal}/gagal', [WalletAdminController::class, 'markFailed'])->name('wallet.withdrawals.failed');
    Route::post('saku/rekonsiliasi/{reconciliation}', [WalletAdminController::class, 'recordReconciliation'])->name('wallet.reconciliations.record');
});
