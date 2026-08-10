<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\Informasi1Controller;
use App\Http\Controllers\Informasi2Controller;
use App\Http\Controllers\Informasi3Controller;
use App\Http\Controllers\Informasi4Controller;
use App\Http\Controllers\Informasi5Controller;
use App\Http\Controllers\Informasi6Controller;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::post('/import/penjualan', [ImportController::class, 'storePenjualan'])->name('import.penjualan');
    Route::post('/import/pengeluaran', [ImportController::class, 'storePengeluaran'])->name('import.pengeluaran');
    Route::get('/import/template/{jenis}', [ImportController::class, 'downloadTemplate'])->name('import.template');

    Route::get('/informasi-strategis/1', [Informasi1Controller::class, 'index'])->name('informasi1');
    Route::get('/informasi-strategis/2', [Informasi2Controller::class, 'index'])->name('informasi2');
    Route::get('/informasi-strategis/3', [Informasi3Controller::class, 'index'])->name('informasi3');
    Route::get('/informasi-strategis/4', [Informasi4Controller::class, 'index'])->name('informasi4');
    Route::get('/informasi-strategis/5', [Informasi5Controller::class, 'index'])->name('informasi5');
    Route::get('/informasi-strategis/6', [Informasi6Controller::class, 'index'])->name('informasi6');
});

require __DIR__.'/auth.php';
