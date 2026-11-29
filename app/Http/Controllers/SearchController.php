<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchPlateRequest;
use App\Models\ParkingTransaction;
use App\Services\RouteFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SearchController extends Controller
{
    // Lokasi motor tidak boleh tersimpan di cache peramban atau perantara
    private const TANPA_CACHE = ['Cache-Control' => 'no-store, private'];

    public function index(): View
    {
        return view('home');
    }

    public function search(SearchPlateRequest $request, RouteFinder $finder): JsonResponse
    {
        // Hanya transaksi aktif dengan plat yang cocok persis
        $trx = ParkingTransaction::active()
            ->whereHas('vehicle', fn ($q) => $q->where('plate_number', $request->validated('plat')))
            ->with(['slot.block', 'slot.mapCell'])
            ->first();

        // Pesan sama untuk plat yang tidak pernah parkir dan yang sudah keluar,
        // supaya pencarian tidak membocorkan riwayat
        if ($trx === null) {
            return response()->json([
                'found'   => false,
                'message' => 'Motor dengan nomor plat tersebut tidak ditemukan di area parkir.',
            ], 200, self::TANPA_CACHE);
        }

        $slot  = $trx->slot;
        $jalur = $finder->routeTo($slot);

        // Sengaja hanya memuat data slot dan rute: tanpa plat, pemilik, waktu masuk, atau petugas
        return response()->json([
            'found'        => true,
            'slot'         => [
                'id'         => $slot->id,
                'code'       => $slot->label,
                'block_code' => $slot->block->code,
                'block_name' => $slot->block->name,
                'coordinate' => ($slot->mapCell->x + 1) . ', ' . ($slot->mapCell->y + 1),
            ],
            'distance'     => $finder->distanceTo($slot),
            'route'        => $jalur,
            'instructions' => $finder->instructions($jalur),
        ], 200, self::TANPA_CACHE);
    }
}
