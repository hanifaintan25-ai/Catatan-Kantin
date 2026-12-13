<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Sidebar: Dashboard, Transaksi, Laporan Keuangan, Target Keuntungan.
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Pemasukan & pengeluaran digabung di sini, termasuk riwayatnya (tidak ada halaman terpisah).
Route::resource('transaksi', TransactionController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['transaksi' => 'transaction']);

Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('laporan.pdf');

Route::get('/target', [TargetController::class, 'index'])->name('target.index');
Route::post('/target', [TargetController::class, 'store'])->name('target.store');
