@extends('layouts.panel')

@section('title', 'Daftar Terparkir')
@section('heading', 'Daftar Terparkir')
@section('subheading', 'Seluruh kendaraan yang saat ini berada di area parkir.')

@section('actions')
    <a href="{{ route('parking.entry') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-box-arrow-in-right me-1"></i>Catat masuk
    </a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Sedang terparkir</div>
            <div class="fs-2 fw-semibold text-danger">{{ $ringkasan['total'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Slot kosong</div>
            <div class="fs-2 fw-semibold text-success">{{ $ringkasan['kosong'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Rata-rata lama parkir</div>
            <div class="fs-4 fw-semibold">
                {{ $ringkasan['rata_menit'] !== null ? \App\Models\ParkingTransaction::formatDuration($ringkasan['rata_menit']) : '-' }}
            </div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Paling lama parkir</div>
            @if ($ringkasan['terlama'])
                <div class="fs-4 fw-semibold">{{ $ringkasan['terlama']->duration }}</div>
                <div class="small"><span class="plate">{{ $ringkasan['terlama']->vehicle->plate_number }}</span></div>
            @else
                <div class="fs-4 fw-semibold">-</div>
            @endif
        </div></div>
    </div>
</div>

@if ($perBlok->isNotEmpty())
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="small text-body-secondary me-1">Terisi per blok:</span>
        @foreach ($perBlok as $kode => $jumlah)
            <span class="badge text-bg-primary">{{ $kode }}: {{ $jumlah }}</span>
        @endforeach
    </div>
@endif

<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('parking.index') }}" id="formFilter" class="row g-2 mb-3">
            <div class="col-sm-6 col-lg-3">
                <select name="blok" id="blok" class="form-select" aria-label="Filter blok">
                    <option value="">Semua blok</option>
                    @foreach ($blocks as $b)
                        <option value="{{ $b->id }}" @selected($blokId === $b->id)>{{ $b->code }} - {{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <select name="urut" id="urut" class="form-select" aria-label="Urutan">
                    <option value="terlama" @selected($urut === 'terlama')>Terlama parkir lebih dulu</option>
                    <option value="terbaru" @selected($urut === 'terbaru')>Terbaru masuk lebih dulu</option>
                    <option value="plat"    @selected($urut === 'plat')>Urut nomor plat</option>
                    <option value="slot"    @selected($urut === 'slot')>Urut slot</option>
                </select>
            </div>
            <div class="col-lg-4 ms-lg-auto">
                <input type="search" id="filterAktif" class="form-control" placeholder="Cari plat atau slot (contoh: a5)"
                       aria-label="Cari di daftar">
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tabelAktif">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Plat</th>
                        <th>Slot</th>
                        <th>Masuk</th>
                        <th>Lama parkir</th>
                        <th>Dicatat oleh</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($aktif as $t)
                    <tr data-cari="{{ $t->vehicle->plate_number }}{{ str_replace('-', '', $t->slot->label) }}">
                        <td>{{ $loop->iteration }}</td>
                        <td><span class="plate">{{ $t->vehicle->plate_number }}</span></td>
                        <td>
                            <span class="fw-semibold">{{ $t->slot->label }}</span>
                            <div class="small text-body-secondary">{{ $t->slot->block->name }}</div>
                        </td>
                        <td>{{ $t->entered_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $t->duration }}</td>
                        <td>{{ $t->entryUser->name }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('parking.exit.find') }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="plate_number" value="{{ $t->vehicle->plate_number }}">
                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-right"></i> Catat keluar
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-0">
                            @include('partials.empty', [
                                'icon'  => 'bi-p-square',
                                'title' => $blokId ? 'Tidak ada kendaraan di blok ini' : 'Area parkir sedang kosong',
                                'text'  => 'Kendaraan yang dicatat masuk akan tampil di sini.',
                            ])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div id="kosongFilter" class="text-center text-body-secondary py-3 d-none">
            Tidak ada kendaraan yang cocok dengan pencarian.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Filter blok dan urutan langsung diterapkan saat dipilih
    $('#blok, #urut').on('change', function () {
        $('#formFilter').trigger('submit');
    });

    // Pencarian di sisi peramban: "a5" menemukan slot A-5, "p12" menemukan plat berawalan P12
    $('#filterAktif').on('input', function () {
        var q = $(this).val().toUpperCase().replace(/[^A-Z0-9]/g, '');
        var $baris = $('#tabelAktif tbody tr[data-cari]');

        $baris.each(function () {
            $(this).toggle(String($(this).data('cari')).indexOf(q) !== -1);
        });

        $('#kosongFilter').toggleClass('d-none', $baris.filter(':visible').length > 0 || $baris.length === 0);
    });
</script>
@endpush
