<?php

namespace App\Http\Controllers;

use App\Models\ParkingTransaction;
use App\Models\Slot;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $aktif  = Slot::where('is_active', true)->count();
        $terisi = ParkingTransaction::active()->count();

        $parkir = [
            'semua'          => Slot::count(),
            'total'          => $aktif,
            'terisi'         => $terisi,
            'kosong'         => Slot::available()->count(),
            'masuk_hari_ini' => ParkingTransaction::whereDate('entered_at', today())->count(),
            'persen'         => $aktif > 0 ? (int) round($terisi / $aktif * 100) : 0,
        ];

        $terbaru = ParkingTransaction::with(['vehicle', 'slot.block'])
            ->orderByDesc('entered_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $pengguna = null;
        if (auth()->user()->isAdmin()) {
            $pengguna = [
                'total'   => User::count(),
                'aktif'   => User::where('is_active', true)->count(),
                'admin'   => User::where('role', User::ROLE_ADMIN)->count(),
                'petugas' => User::where('role', User::ROLE_PETUGAS)->count(),
            ];
        }

        return view('dashboard', compact('parkir', 'terbaru', 'pengguna'));
    }
}
