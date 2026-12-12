<?php

use App\Http\Controllers\ApplicationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('pengajuan')->name('applications.')->controller(ApplicationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/baru', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{application}', 'show')->whereNumber('application')->name('show');
    Route::get('/{application}/foto/{index}', 'photo')->whereNumber('application')->whereNumber('index')->name('photo');
    Route::post('/{application}/estimasi', 'estimate')->whereNumber('application')->name('estimate');
    Route::post('/{application}/lanjutkan', 'convert')->whereNumber('application')->name('convert');
    Route::post('/{application}/pemeriksaan', 'inspect')->whereNumber('application')->name('inspect');
    Route::post('/{application}/tolak', 'reject')->whereNumber('application')->name('reject');
    Route::post('/{application}/batalkan', 'cancel')->whereNumber('application')->name('cancel');
    Route::get('/{application}/rincian', 'quote')->whereNumber('application')->name('quote');
    Route::post('/{application}/persetujuan', 'agree')->whereNumber('application')->name('agree');
});
