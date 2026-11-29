<?php

use App\Http\Controllers\ParkingController;
use Illuminate\Support\Facades\Route;

// Modul Anggota 3: kendaraan masuk/keluar, daftar terparkir, laporan riwayat
Route::middleware('auth')->prefix('parkir')->name('parking.')->group(function () {
    Route::get('/masuk', [ParkingController::class, 'entryForm'])->name('entry');
    Route::post('/masuk/rekomendasi', [ParkingController::class, 'recommend'])->name('entry.recommend');
    Route::post('/masuk', [ParkingController::class, 'storeEntry'])->name('entry.store');
});
