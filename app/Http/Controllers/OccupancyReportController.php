<?php

namespace App\Http\Controllers;

use App\Http\Requests\OccupancyReportRequest;
use App\Services\OccupancyReport;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OccupancyReportController extends Controller
{
    public function index(OccupancyReportRequest $request, OccupancyReport $report): View
    {
        $f    = $request->filters();
        $data = $report->build($f['from'], $f['to']);
        $rows = $data['rows'];

        return view('reports.occupancy', [
            'rows'      => $rows,
            'total'     => $data['total'],
            'busiest'   => $data['busiest'],
            'f'         => $f,
            'periode'   => $this->labelPeriode($f),
            'chart'     => [
                'labels'    => $rows->pluck('kode')->all(),
                'terisi'    => $rows->pluck('terisi')->all(),
                'kosong'    => $rows->pluck('kosong')->all(),
                'nonaktif'  => $rows->pluck('nonaktif')->all(),
                'transaksi' => $rows->pluck('transaksi')->all(),
            ],
            // Semua kunci filter disertakan (walau kosong) agar ekspor memakai filter yang persis sama
            'eksporUrl' => route('reports.occupancy.export', array_map(fn ($v) => $v ?? '', $f)),
        ]);
    }

    public function export(OccupancyReportRequest $request, OccupancyReport $report): StreamedResponse
    {
        $f    = $request->filters();
        $data = $report->build($f['from'], $f['to']);

        $nama = 'okupansi-blok_'
            . ($f['from'] ? Carbon::parse($f['from'])->format('Ymd') : 'awal')
            . '_'
            . ($f['to'] ? Carbon::parse($f['to'])->format('Ymd') : 'sekarang')
            . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8 dengan benar

            // Pemisah titik koma (pengaturan regional Indonesia), tanpa karakter escape
            $tulis = fn (array $baris) => fputcsv(
                $out,
                array_map(fn ($nilai) => self::aman($nilai), $baris),
                ';', '"', ''
            );

            $tulis([
                'Kode Blok', 'Nama Blok', 'Jumlah Slot', 'Slot Aktif', 'Slot Nonaktif',
                'Terisi', 'Kosong', 'Okupansi (%)', 'Transaksi Masuk (periode)',
                'Rata-rata Lama Parkir (menit)',
            ]);

            foreach ($data['rows'] as $r) {
                $tulis([
                    $r['kode'], $r['nama'], $r['total'], $r['aktif'], $r['nonaktif'],
                    $r['terisi'], $r['kosong'], self::angka($r['persen']),
                    $r['transaksi'], $r['rata_menit'] ?? '',
                ]);
            }

            $t = $data['total'];
            $tulis([
                'TOTAL', '', $t['total'], $t['aktif'], $t['nonaktif'],
                $t['terisi'], $t['kosong'], self::angka($t['persen']),
                $t['transaksi'], $t['rata_menit'] ?? '',
            ]);

            fclose($out);
        }, $nama, [
            'Content-Type'  => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    // ------------------------------------------------------------------

    private function labelPeriode(array $f): string
    {
        $fmt = fn ($tgl) => Carbon::parse($tgl)->locale('id')->translatedFormat('j F Y');

        return ($f['from'] ? $fmt($f['from']) : 'awal data') . ' s.d. ' . ($f['to'] ? $fmt($f['to']) : 'sekarang');
    }

    // 80.0 -> "80,0" (koma desimal, tanpa pemisah ribuan)
    private static function angka(?float $nilai): string
    {
        return $nilai === null ? '' : number_format($nilai, 1, ',', '');
    }

    // Teks yang diawali karakter rumus diberi awalan ' agar tidak dijalankan Excel
    private static function aman(mixed $nilai): mixed
    {
        if (is_string($nilai) && $nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $nilai;
        }

        return $nilai;
    }
}
