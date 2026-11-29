<?php

use App\Http\Controllers\MapController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

// Modul Anggota 4: beranda, pencarian plat, peta, kendaraan, laporan okupansi

// SEMENTARA: Anggota 4 akan mengganti beranda ini dengan halaman pencarian plat.
Route::view('/', 'home')->name('home');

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