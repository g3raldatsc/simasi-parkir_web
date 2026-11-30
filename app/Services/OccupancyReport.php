<?php

namespace App\Services;

use App\Models\Block;
use App\Models\ParkingTransaction;
use App\Models\Slot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menghitung okupansi tiap blok.
 *  - Kondisi saat ini: dihitung dari slot dan transaksi aktif (status slot tidak disimpan, melainkan diturunkan).
 *  - Pemakaian: transaksi yang masuk pada rentang tanggal tertentu.
 */
class OccupancyReport
{
    /**
     * @return array{rows: Collection, total: array, busiest: ?array}
     */
    public function build(?string $from, ?string $to): array
    {
        $blocks = Block::orderBy('code')
            ->withCount([
                'slots',
                'slots as active_slots_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->get();

        // Slot kosong per blok: aktif dan tidak punya transaksi aktif (scope yang sama dengan rekomendasi slot)
        $kosong = Slot::available()
            ->selectRaw('block_id, count(*) as jumlah')
            ->groupBy('block_id')
            ->pluck('jumlah', 'block_id');

        // Transaksi yang masuk pada periode, dikelompokkan per blok
        $periode = ParkingTransaction::query()
            ->join('slots', 'slots.id', '=', 'parking_transactions.slot_id')
            ->when($from, fn ($q, $v) => $q->where('parking_transactions.entered_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($to, fn ($q, $v) => $q->where('parking_transactions.entered_at', '<=', Carbon::parse($v)->endOfDay()))
            ->get(['parking_transactions.entered_at', 'parking_transactions.exited_at', 'slots.block_id'])
            ->groupBy('block_id');

        $rows = $blocks->map(function (Block $b) use ($kosong, $periode) {
            $total  = (int) $b->slots_count;
            $aktif  = (int) $b->active_slots_count;
            $kosongBlok = min((int) $kosong->get($b->id, 0), $aktif);
            $terisi = $aktif - $kosongBlok;

            $trx   = $periode->get($b->id, collect());
            $menit = $trx
                ->filter(fn ($t) => $t->exited_at !== null)
                ->map(fn ($t) => max(0, (int) floor($t->entered_at->diffInMinutes($t->exited_at))));

            return [
                'id'          => $b->id,
                'kode'        => $b->code,
                'nama'        => $b->name,
                'total'       => $total,
                'aktif'       => $aktif,
                'nonaktif'    => $total - $aktif,
                'terisi'      => $terisi,
                'kosong'      => $kosongBlok,
                'persen'      => $aktif > 0 ? round($terisi / $aktif * 100, 1) : null,
                'transaksi'   => $trx->count(),
                'selesai'     => $menit->count(),
                'total_menit' => (int) $menit->sum(),
                'rata_menit'  => $menit->isEmpty() ? null : (int) round($menit->avg()),
            ];
        });

        $aktif   = (int) $rows->sum('aktif');
        $terisi  = (int) $rows->sum('terisi');
        $selesai = (int) $rows->sum('selesai');

        $total = [
            'total'      => (int) $rows->sum('total'),
            'aktif'      => $aktif,
            'nonaktif'   => (int) $rows->sum('nonaktif'),
            'terisi'     => $terisi,
            'kosong'     => (int) $rows->sum('kosong'),
            'persen'     => $aktif > 0 ? round($terisi / $aktif * 100, 1) : null,
            'transaksi'  => (int) $rows->sum('transaksi'),
            'rata_menit' => $selesai > 0 ? (int) round($rows->sum('total_menit') / $selesai) : null,
        ];

        // Blok dengan transaksi terbanyak pada periode. Bila seri, kode blok yang lebih awal.
        $busiest = $rows
            ->where('transaksi', '>', 0)
            ->sortBy([['transaksi', 'desc'], ['kode', 'asc']])
            ->first();

        return ['rows' => $rows, 'total' => $total, 'busiest' => $busiest];
    }
}
