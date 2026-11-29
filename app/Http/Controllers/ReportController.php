<?php

namespace App\Http\Controllers;

use App\Http\Requests\HistoryReportRequest;
use App\Models\Block;
use App\Models\ParkingTransaction;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const MAKS_CETAK = 1000;

    public function history(HistoryReportRequest $request): View
    {
        $f     = $request->filters();
        $query = $this->query($f);

        $riwayat = (clone $query)
            ->with(['vehicle', 'slot.block', 'entryUser', 'exitUser'])
            ->orderByDesc('entered_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('reports.history', [
            'riwayat'   => $riwayat,
            'ringkasan' => $this->ringkasan($query),
            'f'         => $f,
            'blocks'    => Block::orderBy('code')->get(),
            // Semua kunci filter disertakan (walau kosong) agar halaman cetak memakai filter yang persis sama
            'cetakUrl'  => route('reports.history.print', array_map(fn ($v) => $v ?? '', $f)),
        ]);
    }

    public function historyPrint(HistoryReportRequest $request): View
    {
        $f     = $request->filters();
        $query = $this->query($f);

        $rows = (clone $query)
            ->with(['vehicle', 'slot.block', 'entryUser', 'exitUser'])
            ->orderByDesc('entered_at')
            ->orderByDesc('id')
            ->limit(self::MAKS_CETAK + 1)
            ->get();

        $blok = $f['block'] ? Block::find($f['block']) : null;

        return view('reports.history-print', [
            'rows'        => $rows->take(self::MAKS_CETAK),
            'terpotong'   => $rows->count() > self::MAKS_CETAK,
            'maks'        => self::MAKS_CETAK,
            'ringkasan'   => $this->ringkasan($query),
            'f'           => $f,
            'blokLabel'   => $blok ? "{$blok->code} - {$blok->name}" : 'Semua blok',
            'dicetakOleh' => $request->user()->name,
        ]);
    }

    // ------------------------------------------------------------------

    // Satu sumber filter untuk halaman laporan dan halaman cetak
    private function query(array $f): Builder
    {
        return ParkingTransaction::query()
            ->when($f['from'], fn ($q, $v) => $q->where('entered_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($f['to'], fn ($q, $v) => $q->where('entered_at', '<=', Carbon::parse($v)->endOfDay()))
            ->when($f['block'], fn ($q, $v) => $q->whereHas('slot', fn ($s) => $s->where('block_id', $v)))
            ->when($f['status'] === 'aktif', fn ($q) => $q->whereNull('exited_at'))
            ->when($f['status'] === 'selesai', fn ($q) => $q->whereNotNull('exited_at'))
            ->when($f['q'] !== '', function ($q) use ($f) {
                $plat = Vehicle::normalize($f['q']);

                if ($plat !== '') {
                    $q->whereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', "%{$plat}%"));
                }
            });
    }

    private function ringkasan(Builder $query): array
    {
        $total = (clone $query)->count();
        $aktif = (clone $query)->whereNull('exited_at')->count();

        // Rata-rata hanya untuk transaksi yang sudah selesai
        $menit = (clone $query)
            ->whereNotNull('exited_at')
            ->get(['entered_at', 'exited_at'])
            ->map(fn ($t) => max(0, (int) floor($t->entered_at->diffInMinutes($t->exited_at))));

        return [
            'total'      => $total,
            'aktif'      => $aktif,
            'selesai'    => $total - $aktif,
            'rata_menit' => $menit->isEmpty() ? null : (int) round($menit->avg()),
        ];
    }
}
