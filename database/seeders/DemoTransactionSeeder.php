<?php

namespace Database\Seeders;

use App\Models\ParkingTransaction;
use App\Models\Slot;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        if (ParkingTransaction::exists()) {
            return;   // jangan menimpa data yang sudah ada
        }

        $petugas = User::where('role', User::ROLE_PETUGAS)->orderBy('id')->pluck('id')->all();
        if ($petugas === []) {
            $this->command?->warn('Tidak ada akun petugas. Jalankan UserSeeder terlebih dahulu.');

            return;
        }

        // "A-5" => model Slot
        $slot = Slot::with('block')->get()
            ->keyBy(fn (Slot $s) => $s->block->code . '-' . $s->number);

        // Riwayat selesai: [plat, slot, hari lalu, jam masuk, menit masuk, lama parkir (menit)]
        $riwayat = [
            ['P1234XL', 'A-5', 2, 8, 15, 225],   // kendaraan yang sama juga parkir hari ini
            ['N4563KK', 'A-3', 3, 9,  5, 160],
            ['L1020AB', 'C-1', 1, 7, 20, 240],
            ['N7788CD', 'E-2', 1, 8,  5, 185],
            ['P3344EF', 'F-1', 2, 7, 45, 300],
            ['B5566GH', 'G-4', 2, 9, 10, 150],
            ['P8899IJ', 'H-2', 3, 8, 30, 270],
            ['N1122KL', 'I-3', 3, 10, 0, 120],
            ['P6677MN', 'J-1', 4, 7, 15, 330],
            ['M3344OP', 'K-3', 4, 9, 40, 210],
            ['P5544QR', 'K-7', 5, 8,  0, 195],
            ['L9988ST', 'B-1', 5, 7, 50, 360],
        ];

        foreach ($riwayat as $i => [$plat, $label, $hari, $jam, $menit, $lama]) {
            $masuk = now()->subDays($hari)->setTime($jam, $menit);

            ParkingTransaction::create([
                'vehicle_id'    => Vehicle::firstOrCreate(['plate_number' => $plat])->id,
                'slot_id'       => $slot[$label]->id,
                'entry_user_id' => $petugas[$i % count($petugas)],
                'exit_user_id'  => $petugas[($i + 1) % count($petugas)],
                'entered_at'    => $masuk,
                'exited_at'     => $masuk->copy()->addMinutes($lama),
            ]);
        }

        // Sedang parkir: urutannya sama dengan pengujian di laporan Algoritma
        // [plat, slot, menit yang lalu]
        $aktif = [
            ['P1234XL', 'A-5', 150],
            ['P2233XJ', 'A-4', 120],
            ['N4563KK', 'A-3',  95],
            ['P9988L',  'B-5',  70],
            ['M4512HI', 'D-1',  45],
            ['P4567CJ', 'A-2',  20],
        ];

        foreach ($aktif as $i => [$plat, $label, $menitLalu]) {
            ParkingTransaction::create([
                'vehicle_id'    => Vehicle::firstOrCreate(['plate_number' => $plat])->id,
                'slot_id'       => $slot[$label]->id,
                'entry_user_id' => $petugas[$i % count($petugas)],
                'exit_user_id'  => null,
                'entered_at'    => now()->subMinutes($menitLalu),
                'exited_at'     => null,
            ]);
        }
    }
}
