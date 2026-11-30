<?php

use App\Http\Controllers\MapController;
use App\Http\Controllers\OccupancyReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

// Modul Gilang: beranda, pencarian plat, peta, kendaraan, laporan okupansi

// Beranda dan pencarian plat (publik)
Route::get('/', [SearchController::class, 'index'])->name('home');
Route::get('/cari', [SearchController::class, 'search'])
    ->middleware('throttle:10,1')          // maksimal 10 pencarian per menit per IP
    ->name('search');

// Peta ketersediaan slot (publik)
Route::get('/peta', [MapController::class, 'show'])->name('map');
Route::get('/api/peta', [MapController::class, 'data'])
    ->middleware('throttle:60,1')          // maksimal 60 permintaan per menit per IP
    ->name('map.data');

// Data kendaraan: dapat diakses petugas dan admin
Route::middleware('auth')->group(function () {
    Route::resource('kendaraan', VehicleController::class)
        ->parameters(['kendaraan' => 'vehicle'])
        ->names('vehicles')
        ->except('show');
});

// Laporan okupansi: khusus admin
Route::middleware(['auth', 'role:admin'])->prefix('laporan')->group(function () {
    Route::get('/okupansi', [OccupancyReportController::class, 'index'])->name('reports.occupancy');
    Route::get('/okupansi/ekspor', [OccupancyReportController::class, 'export'])->name('reports.occupancy.export');
});
