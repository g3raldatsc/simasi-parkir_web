<?php

namespace App\Http\Controllers;

use App\Models\MapCell;
use App\Models\ParkingTransaction;
use App\Models\Slot;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class MapController extends Controller
{
    public function show(): View
    {
        return view('map.show');
    }

    // Data peta untuk peta publik dan peta operasional.
    // Hanya memuat status slot. Plat nomor dan pemilik gak pernah dikirim.
    // Memenuhi permasalahan dar Pak Gama, yang katanya keamanan data.

    public function data(): JsonResponse
    {
        $cells = MapCell::orderBy('y')->orderBy('x')->get();

        $slots = Slot::with('block')->get()->keyBy('map_cell_id');

        // Satu query untuk semua slot yang sedang terisi: [slot_id => indeks]
        $terisi = ParkingTransaction::active()->pluck('slot_id')->flip();

        $ringkasan = ['total' => 0, 'available' => 0, 'occupied' => 0, 'inactive' => 0];

        $daftarSel = $cells->map(function (MapCell $cell) use ($slots, $terisi, &$ringkasan) {
            $item = [
                'x' => $cell->x,
                'y' => $cell->y,
                'type' => $cell->type,
                'label' => $cell->label,
                'slot' => null,
            ];

            if ($cell->type === 'slot') {
                $slot = $slots->get($cell->id);

                if ($slot !== null) {
                    $status = ! $slot->is_active
                        ? 'inactive'
                        : ($terisi->has($slot->id) ? 'occupied' : 'available');

                    $item['slot'] = [
                        'id' => $slot->id,
                        'code' => $slot->block->code . '-' . $slot->number,
                        'status' => $status,
                    ];

                    $ringkasan['total']++;
                    $ringkasan[$status]++;
                }
            }

            return $item;
        })->values();

        return response()->json([
            'width' => $cells->max('x') + 1,
            'height' => $cells->max('y') + 1,
            'summary' => $ringkasan,
            'updated_at' => now()->format('H:i:s'),
            'cells' => $daftarSel,
        ]);
    }
}
