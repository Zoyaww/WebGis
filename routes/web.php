<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RekapKecamatanController;
use App\Http\Controllers\RekapPuskesmasController;
use App\Http\Controllers\StuntingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik
|--------------------------------------------------------------------------
|
| Pengunjung tidak perlu login untuk membuka peta.
|
*/

Route::get('/', [DashboardController::class, 'index'])
    ->name('home');

Route::get('/api/stuntings', [StuntingController::class, 'api'])
    ->name('api.stuntings');

/*
|--------------------------------------------------------------------------
| Login Admin
|--------------------------------------------------------------------------
*/

Route::get('/login', [LoginController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.post');

Route::get('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Halaman Admin
|--------------------------------------------------------------------------
|
| Hanya admin yang sudah login yang dapat mengakses bagian ini.
|
*/

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get(
            '/dashboard',
            [AdminDashboardController::class, 'index']
        )->name('dashboard');

        Route::resource(
            'stuntings',
            AdminController::class
        )->except(['show']);

        Route::resource(
            'rekap-kecamatan',
            RekapKecamatanController::class
        );

        Route::resource(
            'rekap-puskesmas',
            RekapPuskesmasController::class
        );
    });