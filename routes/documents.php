<?php

use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(DocumentController::class)->group(function () {
    Route::middleware('role:admin')->group(function () {
        Route::get('/laporan', 'reports')->name('reports.index');
        Route::get('/laporan/pdf', 'export')->name('reports.pdf');
    });
    Route::get('/transaksi/{loan}/bukti', 'receipt')->whereNumber('loan')->name('loans.receipt');
    Route::get('/verifikasi/{token}', 'verify')->where('token', '[A-Za-z0-9_-]{24,128}')
        ->middleware('role:admin,petugas')->name('qr.show');
});
