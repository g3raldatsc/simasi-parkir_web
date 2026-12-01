<?php

use App\Http\Controllers\ParkingController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Modul Alif, Gilang: kendaraan masuk/keluar, daftar terparkir, laporan riwayat
Route::middleware('auth')->group(function () {

    Route::prefix('parkir')->name('parking.')->group(function () {
        // Daftar kendaraan yang sedang parkir
        Route::get('/', [ParkingController::class, 'index'])->name('index');

        // Kendaraan masuk
        Route::get('/masuk', [ParkingController::class, 'entryForm'])->name('entry');
        Route::post('/masuk/rekomendasi', [ParkingController::class, 'recommend'])->name('entry.recommend');
        Route::post('/masuk', [ParkingController::class, 'storeEntry'])->name('entry.store');

        // Kendaraan keluar
        Route::get('/keluar', [ParkingController::class, 'exitForm'])->name('exit');
        Route::post('/keluar/cari', [ParkingController::class, 'findExit'])->name('exit.find');
        Route::post('/keluar', [ParkingController::class, 'storeExit'])->name('exit.store');
    });

    // Laporan (laporan okupansi khusus admin ditambahkan pada tahap berikutnya)
    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/riwayat', [ReportController::class, 'history'])->name('history');
        Route::get('/riwayat/cetak', [ReportController::class, 'historyPrint'])->name('history.print');
    });
});
