@extends('layouts.panel')

@section('title', 'Kendaraan Masuk')
@section('heading', 'Kendaraan Masuk')
@section('subheading', 'Masukkan nomor plat untuk mendapatkan slot kosong terdekat dari gerbang.')

@section('content')
<div class="row g-4">
    <div class="col-lg-6 col-xl-5">
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('parking.entry.recommend') }}" novalidate>
                    @csrf
                    <label for="plate_number" class="form-label">Nomor plat kendaraan</label>
                    <input type="text" id="plate_number" name="plate_number" value="{{ old('plate_number') }}"
                           class="form-control form-control-lg plate-input @error('plate_number') is-invalid @enderror"
                           placeholder="P1234XL" maxlength="15" autocomplete="off" autofocus required>
                    @error('plate_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Spasi dan tanda hubung dihapus otomatis.</div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">
                        <i class="bi bi-signpost-split me-2"></i>Cari slot terbaik
                    </button>
                </form>
            </div>
        </div>

        <p class="mt-3 mb-0 text-body-secondary small">
            Slot kosong saat ini: <span class="fw-semibold text-body">{{ $kosong }}</span> dari {{ $total }} slot aktif.
        </p>
    </div>

    <div class="col-lg-6 col-xl-7">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 mb-3">Masuk terakhir</h2>

                @forelse ($terakhir as $t)
                    <div class="d-flex align-items-center justify-content-between gap-3 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                        <span class="plate">{{ $t->vehicle->plate_number }}</span>
                        <div class="text-end small">
                            <div class="fw-semibold">{{ $t->slot->label }}</div>
                            <div class="text-body-secondary">{{ $t->entered_at->format('d/m H:i') }}</div>
                        </div>
                        <span class="badge {{ $t->isActive() ? 'text-bg-danger' : 'text-bg-secondary' }}">
                            {{ $t->isActive() ? 'Terparkir' : 'Sudah keluar' }}
                        </span>
                    </div>
                @empty
                    <p class="text-body-secondary mb-0">Belum ada kendaraan yang tercatat.</p>
                @endforelse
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
</script>
@endpush
