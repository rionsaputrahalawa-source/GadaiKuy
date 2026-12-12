<?php

use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(WorkspaceController::class)->group(function () {
    Route::get('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/notifikasi', 'notices')->name('notices.index');
    Route::post('/notifikasi/baca-semua', 'markAllRead')->name('notices.read-all');
    Route::post('/notifikasi/{notice}/baca', 'markRead')->whereUuid('notice')->name('notices.read');

    Route::middleware('role:admin')->group(function () {
        Route::get('/pengaturan', 'settings')->name('settings.index');
        Route::put('/pengaturan/tarif', 'updateSettings')->name('settings.update');
        Route::post('/pengaturan/kategori', 'saveCategory')->name('categories.store');
        Route::put('/pengaturan/kategori/{category}', 'saveCategory')->whereNumber('category')->name('categories.update');
        Route::get('/aktivitas', 'audit')->name('audit.index');
    });
});
