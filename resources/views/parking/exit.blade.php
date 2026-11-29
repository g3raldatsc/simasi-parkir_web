@extends('layouts.panel')

@section('title', 'Kendaraan Keluar')
@section('heading', 'Kendaraan Keluar')
@section('subheading', 'Cari kendaraan lewat nomor plat, atau pilih dari daftar kendaraan yang sedang parkir.')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('parking.exit.find') }}" novalidate>
                    @csrf
                    <label for="plate_number" class="form-label">Nomor plat kendaraan</label>
                    <input type="text" id="plate_number" name="plate_number" value="{{ old('plate_number') }}"
                           class="form-control form-control-lg plate-input @error('plate_number') is-invalid @enderror"
                           placeholder="P1234XL" maxlength="15" autocomplete="off" autofocus required>
                    @error('plate_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Spasi dan tanda hubung dihapus otomatis.</div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">
                        <i class="bi bi-search me-2"></i>Cari kendaraan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 mb-0">
                        Sedang terparkir <span class="badge text-bg-primary ms-1">{{ $aktif->count() }}</span>
                    </h2>
                    <input type="search" id="filterAktif" class="form-control form-control-sm"
                           style="max-width: 240px" placeholder="Filter plat atau slot" aria-label="Filter daftar">
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tabelAktif">
                        <thead class="table-light">
                            <tr>
                                <th>Plat</th>
                                <th>Slot</th>
                                <th>Masuk</th>
                                <th>Durasi</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($aktif as $t)
                            <tr data-cari="{{ $t->vehicle->plate_number }}{{ str_replace('-', '', $t->slot->label) }}">
                                <td><span class="plate">{{ $t->vehicle->plate_number }}</span></td>
                                <td class="fw-semibold">{{ $t->slot->label }}</td>
                                <td>{{ $t->entered_at->format('d/m H:i') }}</td>
                                <td>{{ $t->duration }}</td>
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
                                <td colspan="5" class="text-center text-body-secondary py-4">
                                    Tidak ada kendaraan yang sedang parkir.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="kosongFilter" class="text-center text-body-secondary py-3 d-none">
                    Tidak ada kendaraan yang cocok dengan filter.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Rapikan plat saat kolom ditinggalkan. Server tetap menormalisasi ulang.
    $('#plate_number').on('blur', function () {
        $(this).val($(this).val().replace(/[^A-Za-z0-9]/g, '').toUpperCase());
    });

    // Filter daftar di sisi peramban: "a5" menemukan slot A-5, "p12" menemukan plat berawalan P12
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
