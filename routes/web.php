<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RekapKecamatanController;
use App\Http\Controllers\RekapPuskesmasController;
use App\Http\Controllers\StuntingController;
use App\Http\Controllers\StuntingImportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik
|--------------------------------------------------------------------------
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

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.post');
});

Route::get('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Halaman Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard Admin
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/dashboard',
            [AdminDashboardController::class, 'index']
        )->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | Data Stunting
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/stuntings',
            [AdminController::class, 'index']
        )->name('stuntings.index');

        /*
        |--------------------------------------------------------------------------
        | Tambah Tahun
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/stunting-years',
            [AdminController::class, 'storeYear']
        )->name('stunting-years.store');

        /*
        |--------------------------------------------------------------------------
        | Import Excel
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/stuntings/import',
            [StuntingImportController::class, 'create']
        )->name('stuntings.import');

        Route::post(
            '/stuntings/import',
            [StuntingImportController::class, 'store']
        )->name('stuntings.import.store');

        Route::get(
            '/stuntings/template-excel',
            [StuntingImportController::class, 'template']
        )->name('stuntings.import.template');

        /*
        |--------------------------------------------------------------------------
        | Rekap Kecamatan
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'rekap-kecamatan',
            RekapKecamatanController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Rekap Puskesmas
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'rekap-puskesmas',
            RekapPuskesmasController::class
        );
    });