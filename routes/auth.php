<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.portal');
Route::view('/portal', 'auth.portal')->name('portal');
Route::view('/bantuan', 'auth.help')->name('help');
Route::post('/bantuan', [AuthController::class, 'support'])->middleware('throttle:4,30')->name('help.submit');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'staffLogin'])->middleware('throttle:25,1')->name('login.submit');
    Route::view('/portal/masuk', 'auth.customer-login')->name('customer.login');
    Route::post('/portal/masuk', [AuthController::class, 'customerLogin'])->middleware('throttle:25,1')->name('customer.login.submit');
    Route::view('/portal/daftar', 'auth.register')->name('register');
    Route::post('/portal/daftar', [AuthController::class, 'register'])->middleware('throttle:5,10')->name('register.store');
    Route::view('/lupa-kata-sandi', 'auth.forgot')->name('password.request');
    Route::post('/lupa-kata-sandi', [AuthController::class, 'forgot'])->middleware('throttle:5,10')->name('password.email');
    Route::get('/pulihkan/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/pulihkan', [AuthController::class, 'reset'])->middleware('throttle:8,5')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [UserController::class, 'profile'])->name('profile');
    Route::put('/profil', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/kata-sandi', [UserController::class, 'updatePassword'])->middleware('throttle:6,5')->name('profile.password');
    Route::get('/identitas/{user}', [UserController::class, 'identity'])->name('users.identity');

    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('/nasabah', [UserController::class, 'customers'])->name('customers.index');
        Route::get('/nasabah/{user}', [UserController::class, 'review'])->name('customers.show');
        Route::post('/nasabah/{user}/verifikasi', [UserController::class, 'verify'])->name('customers.verify');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/bantuan', [UserController::class, 'supportInbox'])->name('users.support');
        Route::post('/pengguna/bantuan/{id}/selesai', [UserController::class, 'resolveSupport'])->whereNumber('id')->name('users.support.resolve');
        Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
