<?php

use App\Http\Controllers\LoanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(LoanController::class)->group(function () {
    Route::get('/transaksi', 'index')->name('loans.index');
    Route::get('/transaksi/{loan}', 'show')->whereNumber('loan')->name('loans.show');
    Route::get('/pembayaran', 'payments')->name('loans.payments');
    Route::post('/transaksi/{loan}/pembayaran', 'requestPayment')->whereNumber('loan')->name('loans.pay');
    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('/pengajuan/{application}/pencairan','prepare')->whereNumber('application')->name('loans.prepare');
        Route::post('/pengajuan/{application}/cairkan','disburse')->whereNumber('application')->name('loans.disburse');
        Route::post('/transaksi/{loan}/pembayaran/{payment}/verifikasi','verify')->whereNumber(['loan','payment'])->name('loans.verify');
        Route::get('/inventaris','inventory')->name('loans.inventory');
        Route::post('/transaksi/{loan}/penyimpanan','updateInventory')->whereNumber('loan')->name('loans.store');
        Route::get('/lelang','auctions')->name('loans.auctions');
        Route::post('/transaksi/{loan}/lelang','updateAuction')->whereNumber('loan')->name('loans.auction');
    });
});
