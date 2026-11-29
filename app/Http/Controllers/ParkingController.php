<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntryRequest;
use App\Http\Requests\ExitRequest;
use App\Models\ParkingTransaction;
use App\Models\Slot;
use App\Models\Vehicle;
use App\Services\RouteFinder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\Block;
use Illuminate\Http\Request;

class ParkingController extends Controller
{
    // ------------------------------------------------------------------
    //  Daftar kendaraan yang sedang terparkir
    // ------------------------------------------------------------------

    public function index(Request $request): View
    {
        $blokId = $request->integer('blok');
        $urut   = $request->query('urut', 'terlama');

        $aktif = ParkingTransaction::active()
            ->with(['vehicle', 'slot.block', 'entryUser'])
            ->when($blokId, fn ($q) => $q->whereHas('slot', fn ($s) => $s->where('block_id', $blokId)))
            ->get();

        // Paling banyak sejumlah slot (58 baris), jadi diurutkan di memori tanpa paginasi
        $aktif = (match ($urut) {
            'terbaru' => $aktif->sortByDesc('entered_at'),
            'plat'    => $aktif->sortBy(fn ($t) => $t->vehicle->plate_number),
            'slot'    => $aktif->sortBy(fn ($t) => [$t->slot->block->code, $t->slot->number]),
            default   => $aktif->sortBy('entered_at'),
        })->values();

        $menit = $aktif->map(fn ($t) => max(0, (int) floor($t->entered_at->diffInMinutes(now()))));

        return view('parking.index', [
            'aktif'     => $aktif,
            'ringkasan' => [
                'total'      => $aktif->count(),
                'kosong'     => Slot::available()->count(),
                'rata_menit' => $menit->isEmpty() ? null : (int) round($menit->avg()),
                'terlama'    => $aktif->sortBy('entered_at')->first(),
            ],
            'perBlok'   => $aktif->groupBy(fn ($t) => $t->slot->block->code)
                                 ->map(fn ($g) => $g->count())
                                 ->sortKeys(),
            'blocks'    => Block::orderBy('code')->get(),
            'blokId'    => $blokId,
            'urut'      => $urut,
        ]);
    }

    // ------------------------------------------------------------------
    //  Kendaraan masuk
    // ------------------------------------------------------------------

    // Langkah 1: formulir plat
    public function entryForm(): View
    {
        return view('parking.entry', [
            'kosong'   => Slot::available()->count(),
            'total'    => Slot::where('is_active', true)->count(),
            'terakhir' => ParkingTransaction::with(['vehicle', 'slot.block'])
                ->orderByDesc('entered_at')
                ->limit(5)
                ->get(),
        ]);
    }

    // Langkah 2: tampilkan rekomendasi. Belum ada data yang disimpan.
    public function recommend(EntryRequest $request, RouteFinder $finder): View|RedirectResponse
    {
        return $this->tampilkanRekomendasi(
            $request->validated('plate_number'),
            $request->filled('slot_id') ? $request->integer('slot_id') : null,
            $finder
        );
    }

    // Langkah 3: konfirmasi. Di sinilah transaksi dibuat.
    public function storeEntry(EntryRequest $request, RouteFinder $finder): View|RedirectResponse
    {
        $plat   = $request->validated('plate_number');
        $slotId = $request->integer('slot_id');

        try {
            $hasil = DB::transaction(function () use ($plat, $slotId, $request) {
                // Kunci baris slot: dua petugas tidak dapat memakai slot yang sama pada saat bersamaan
                $slot = Slot::whereKey($slotId)->lockForUpdate()->firstOrFail();

                // Pemeriksaan ulang di dalam kunci, karena kondisi bisa berubah sejak rekomendasi
                $slotTerisi = ParkingTransaction::active()
                    ->where('slot_id', $slot->id)
                    ->lockForUpdate()
                    ->first();

                if (! $slot->is_active || $slotTerisi) {
                    return 'slot_tidak_tersedia';
                }

                $kendaraan = Vehicle::firstOrCreate(['plate_number' => $plat]);

                $sudahParkir = ParkingTransaction::active()
                    ->where('vehicle_id', $kendaraan->id)
                    ->lockForUpdate()
                    ->first();

                if ($sudahParkir) {
                    return 'kendaraan_sudah_parkir';
                }

                return ParkingTransaction::create([
                    'vehicle_id'    => $kendaraan->id,
                    'slot_id'       => $slot->id,
                    'entry_user_id' => $request->user()->id,
                    'entered_at'    => now(),
                ]);
            }, 3);   // diulang hingga 3 kali bila terjadi deadlock
        } catch (UniqueConstraintViolationException) {
            // Dua petugas mendaftarkan plat baru yang sama pada detik yang sama
            $hasil = 'kendaraan_sudah_parkir';
        }

        if ($hasil === 'slot_tidak_tersedia') {
            $label = Slot::with('block')->find($slotId)?->label;
            $request->session()->now('error',
                "Slot {$label} baru saja terisi atau dinonaktifkan. Berikut rekomendasi terbaru.");

            return $this->tampilkanRekomendasi($plat, null, $finder);
        }

        if ($hasil === 'kendaraan_sudah_parkir') {
            return redirect()->route('parking.entry')
                ->withInput(['plate_number' => $plat])
                ->with('error', "Kendaraan {$plat} baru saja tercatat parkir oleh petugas lain.");
        }

        $hasil->load('slot.block');

        return redirect()->route('parking.entry')
            ->with('success', "Kendaraan {$plat} tercatat parkir di slot {$hasil->slot->label}.");
    }

    // ------------------------------------------------------------------
    //  Kendaraan keluar
    // ------------------------------------------------------------------

    // Langkah 1: formulir plat dan daftar kendaraan yang sedang parkir
    public function exitForm(): View
    {
        return view('parking.exit', [
            'aktif' => ParkingTransaction::active()
                ->with(['vehicle', 'slot.block'])
                ->orderBy('entered_at')
                ->get(),
        ]);
    }

    // Langkah 2: ringkasan transaksi aktif. Belum ada data yang diubah.
    public function findExit(ExitRequest $request): View|RedirectResponse
    {
        $trx = ParkingTransaction::active()
            ->whereHas('vehicle', fn ($q) => $q->where('plate_number', $request->validated('plate_number')))
            ->with(['vehicle', 'slot.block', 'slot.mapCell', 'entryUser'])
            ->first();

        if ($trx === null) {
            return redirect()->route('parking.exit')
                ->with('error', 'Kendaraan tersebut sudah tidak tercatat parkir.');
        }

        return view('parking.exit-confirm', ['trx' => $trx]);
    }

    // Langkah 3: konfirmasi. Transaksi ditutup, slot otomatis kosong.
    public function storeExit(ExitRequest $request): RedirectResponse
    {
        $plat = $request->validated('plate_number');

        $trx = DB::transaction(function () use ($plat, $request) {
            $kendaraan = Vehicle::where('plate_number', $plat)->first();

            if ($kendaraan === null) {
                return null;
            }

            // Kunci transaksi aktif: dua petugas tidak dapat menutup transaksi yang sama dua kali
            $aktif = ParkingTransaction::active()
                ->where('vehicle_id', $kendaraan->id)
                ->lockForUpdate()
                ->first();

            if ($aktif === null) {
                return null;
            }

            $aktif->update([
                'exited_at'    => now(),
                'exit_user_id' => $request->user()->id,
            ]);

            return $aktif;
        }, 3);

        if ($trx === null) {
            return redirect()->route('parking.exit')
                ->with('error', "Kendaraan {$plat} sudah tidak tercatat parkir. Mungkin sudah dicatat keluar oleh petugas lain.");
        }

        $trx->load('slot.block');

        return redirect()->route('parking.exit')
            ->with('success', "Kendaraan {$plat} keluar dari slot {$trx->slot->label} setelah parkir {$trx->duration}. Slot {$trx->slot->label} kini kosong.");
    }

    // ------------------------------------------------------------------

    private function tampilkanRekomendasi(string $plat, ?int $slotId, RouteFinder $finder): View|RedirectResponse
    {
        $tersedia = Slot::available()->with(['block', 'mapCell'])->get();

        // Daftar pilihan slot lain, diurutkan dari yang terdekat
        $pilihan = $tersedia
            ->map(fn (Slot $s) => ['slot' => $s, 'jarak' => $finder->distanceTo($s)])
            ->filter(fn (array $p) => $p['jarak'] !== null)
            ->sortBy(fn (array $p) => [$p['jarak'], $p['slot']->block->code, $p['slot']->number])
            ->values();

        if ($pilihan->isEmpty()) {
            return redirect()->route('parking.entry')
                ->withInput(['plate_number' => $plat])
                ->withErrors(['plate_number' => 'Area parkir sedang penuh. Tidak ada slot kosong yang dapat dipakai.']);
        }

        $slot   = null;
        $manual = false;

        if ($slotId !== null) {
            $slot = $tersedia->firstWhere('id', $slotId);

            if ($slot === null) {
                session()->now('error', 'Slot pilihan sudah tidak tersedia. Berikut rekomendasi terbaru.');
            } else {
                $manual = true;
            }
        }

        $slot ??= $finder->nearest($tersedia);
        $jalur  = $finder->routeTo($slot);

        return view('parking.entry-confirm', [
            'plat'      => $plat,
            'slot'      => $slot,
            'jarak'     => $finder->distanceTo($slot),
            'jalur'     => $jalur,
            'instruksi' => $finder->instructions($jalur),
            'manual'    => $manual,
            'pilihan'   => $pilihan,
        ]);
    }
}
