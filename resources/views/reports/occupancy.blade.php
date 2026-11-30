@extends('layouts.panel')

@section('title', 'Okupansi per Blok')
@section('heading', 'Okupansi per Blok')
@section('subheading', 'Tingkat keterisian slot tiap blok saat ini, serta pemakaian blok pada periode yang dipilih.')

@section('actions')
    <div class="d-flex gap-2 no-print">
        <a href="{{ $eksporUrl }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-download me-1"></i>Ekspor CSV
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCetak">
            <i class="bi bi-printer me-1"></i>Cetak
        </button>
    </div>
@endsection

@section('content')
<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.occupancy') }}" class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label for="from" class="form-label">Dari tanggal</label>
                <input type="date" id="from" name="from" value="{{ old('from', $f['from']) }}"
                       class="form-control @error('from') is-invalid @enderror">
                @error('from') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="to" class="form-label">Sampai tanggal</label>
                <input type="date" id="to" name="to" value="{{ old('to', $f['to']) }}"
                       class="form-control @error('to') is-invalid @enderror">
                @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Terapkan
                </button>
                <a href="{{ route('reports.occupancy') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-body-secondary me-1">Rentang cepat:</span>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.occupancy', ['from' => now()->toDateString(), 'to' => now()->toDateString()]) }}">Hari ini</a>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.occupancy', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}">7 hari</a>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.occupancy', ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}">30 hari</a>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.occupancy', ['from' => '', 'to' => '']) }}">Semua waktu</a>
        </div>

        <p class="small text-body-secondary mb-0 mt-3">
            Filter tanggal hanya memengaruhi bagian pemakaian pada periode: grafik transaksi dan dua kolom terakhir tabel.
            Kondisi slot selalu menunjukkan keadaan saat ini.
        </p>
    </div>
</div>

<p class="small text-body-secondary mb-3">
    Kondisi slot per {{ now()->locale('id')->translatedFormat('j F Y, H:i') }}. Periode transaksi: {{ $periode }}.
</p>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Okupansi saat ini</div>
            <div class="fs-2 fw-semibold">
                {{ $total['persen'] !== null ? number_format($total['persen'], 1, ',', '.') . '%' : '-' }}
            </div>
            @if ($total['persen'] !== null)
                <div class="progress mt-2" role="progressbar" aria-label="Okupansi keseluruhan"
                     aria-valuenow="{{ round($total['persen']) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ $total['persen'] }}%"></div>
                </div>
            @endif
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Terisi dari slot aktif</div>
            <div class="fs-2 fw-semibold">{{ $total['terisi'] }} <span class="fs-5 text-body-secondary">/ {{ $total['aktif'] }}</span></div>
            <div class="small text-body-secondary">{{ $total['kosong'] }} kosong, {{ $total['nonaktif'] }} nonaktif</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Transaksi pada periode</div>
            <div class="fs-2 fw-semibold">{{ $total['transaksi'] }}</div>
            <div class="small text-body-secondary">kendaraan masuk</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Blok tersibuk pada periode</div>
            @if ($busiest)
                <div class="fs-2 fw-semibold">Blok {{ $busiest['kode'] }}</div>
                <div class="small text-body-secondary">{{ $busiest['transaksi'] }} transaksi</div>
            @else
                <div class="fs-2 fw-semibold">-</div>
                <div class="small text-body-secondary">belum ada transaksi</div>
            @endif
        </div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 mb-3">Kondisi slot per blok (saat ini)</h2>
            <div class="chart-box">
                <canvas id="chartKondisi" role="img"
                        aria-label="Grafik batang bertumpuk jumlah slot terisi, kosong, dan nonaktif pada tiap blok"></canvas>
            </div>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 mb-3">Kendaraan masuk per blok (periode)</h2>
            <div class="chart-box">
                <canvas id="chartTransaksi" role="img"
                        aria-label="Grafik batang jumlah kendaraan yang masuk pada tiap blok selama periode yang dipilih"></canvas>
            </div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th rowspan="2">Blok</th>
                        <th colspan="6" class="text-center border-start">Kondisi saat ini</th>
                        <th colspan="2" class="text-center border-start">Pada periode</th>
                    </tr>
                    <tr>
                        <th class="text-end border-start">Jumlah slot</th>
                        <th class="text-end">Aktif</th>
                        <th class="text-end">Nonaktif</th>
                        <th class="text-end">Terisi</th>
                        <th class="text-end">Kosong</th>
                        <th>Okupansi</th>
                        <th class="text-end border-start">Kendaraan masuk</th>
                        <th class="text-end">Rata-rata lama parkir</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td>
                            <span class="fw-semibold">{{ $r['kode'] }}</span>
                            <span class="small text-body-secondary ms-1">{{ $r['nama'] }}</span>
                        </td>
                        <td class="text-end">{{ $r['total'] }}</td>
                        <td class="text-end">{{ $r['aktif'] }}</td>
                        <td class="text-end">{{ $r['nonaktif'] }}</td>
                        <td class="text-end">{{ $r['terisi'] }}</td>
                        <td class="text-end">{{ $r['kosong'] }}</td>
                        <td class="occ-bar">
                            @if ($r['persen'] !== null)
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" role="progressbar" aria-label="Okupansi blok {{ $r['kode'] }}"
                                         aria-valuenow="{{ round($r['persen']) }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" style="width: {{ $r['persen'] }}%"></div>
                                    </div>
                                    <span class="small fw-semibold text-nowrap">{{ number_format($r['persen'], 1, ',', '.') }}%</span>
                                </div>
                            @else
                                <span class="text-body-secondary">-</span>
                            @endif
                        </td>
                        <td class="text-end">{{ $r['transaksi'] }}</td>
                        <td class="text-end text-nowrap">
                            {{ $r['rata_menit'] !== null ? \App\Models\ParkingTransaction::formatDuration($r['rata_menit']) : '-' }}
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="table-light fw-semibold">
                    <tr>
                        <td>Total</td>
                        <td class="text-end">{{ $total['total'] }}</td>
                        <td class="text-end">{{ $total['aktif'] }}</td>
                        <td class="text-end">{{ $total['nonaktif'] }}</td>
                        <td class="text-end">{{ $total['terisi'] }}</td>
                        <td class="text-end">{{ $total['kosong'] }}</td>
                        <td>{{ $total['persen'] !== null ? number_format($total['persen'], 1, ',', '.') . '%' : '-' }}</td>
                        <td class="text-end">{{ $total['transaksi'] }}</td>
                        <td class="text-end text-nowrap">
                            {{ $total['rata_menit'] !== null ? \App\Models\ParkingTransaction::formatDuration($total['rata_menit']) : '-' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="small text-body-secondary mb-0 mt-3">
            Okupansi = slot terisi : slot aktif. Slot nonaktif tidak dihitung. Rata-rata lama parkir hanya dari transaksi
            yang sudah selesai pada periode.
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    $(function () {
        $('#btnCetak').on('click', function () { window.print(); });

        // Bila pustaka grafik gagal dimuat (misalnya tanpa internet), tabel tetap lengkap
        if (typeof Chart === 'undefined') {
            $('.chart-box').replaceWith(
                '<p class="text-body-secondary small mb-0">Grafik tidak dapat dimuat. Data lengkap tersedia pada tabel di bawah.</p>'
            );
            return;
        }

        var data = @json($chart);

        Chart.defaults.font.family = '"Plus Jakarta Sans", system-ui, sans-serif';
        Chart.defaults.color = '#5f647d';

        var sumbuHitung = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#e9ebf5' } };

        new Chart(document.getElementById('chartKondisi'), {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Terisi',   data: data.terisi,   backgroundColor: '#be123c', borderRadius: 3 },
                    { label: 'Kosong',   data: data.kosong,   backgroundColor: '#15803d', borderRadius: 3 },
                    { label: 'Nonaktif', data: data.nonaktif, backgroundColor: '#94a3b8', borderRadius: 3 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: Object.assign({ stacked: true }, sumbuHitung)
                },
                plugins: { legend: { position: 'bottom' } }
            }
        });

        new Chart(document.getElementById('chartTransaksi'), {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Kendaraan masuk', data: data.transaksi, backgroundColor: '#4338ca', borderRadius: 3 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: { grid: { display: false } }, y: sumbuHitung },
                plugins: { legend: { display: false } }
            }
        });
    });
</script>
@endpush
