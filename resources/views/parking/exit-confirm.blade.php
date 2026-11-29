@extends('layouts.panel')

@section('title', 'Konfirmasi Keluar')
@section('heading', 'Konfirmasi Kendaraan Keluar')
@section('subheading', 'Periksa data berikut, lalu konfirmasi setelah kendaraan meninggalkan area parkir.')

@section('content')
<div class="row g-4">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <span class="plate fs-5">{{ $trx->vehicle->plate_number }}</span>
                    <span class="badge text-bg-danger">Sedang terparkir</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="slot-hero">{{ $trx->slot->label }}</div>
                    <ul class="list-unstyled small mb-0">
                        <li><span class="text-body-secondary">Blok:</span> {{ $trx->slot->block->code }} - {{ $trx->slot->block->name }}</li>
                        <li><span class="text-body-secondary">Koordinat:</span> ({{ $trx->slot->mapCell->x + 1 }}, {{ $trx->slot->mapCell->y + 1 }})</li>
                    </ul>
                </div>

                <dl class="row mb-4">
                    <dt class="col-sm-5 fw-semibold">Waktu masuk</dt>
                    <dd class="col-sm-7">{{ $trx->entered_at->locale('id')->translatedFormat('j F Y, H:i') }}</dd>

                    <dt class="col-sm-5 fw-semibold">Lama parkir</dt>
                    <dd class="col-sm-7">{{ $trx->duration }}</dd>

                    <dt class="col-sm-5 fw-semibold">Dicatat masuk oleh</dt>
                    <dd class="col-sm-7 mb-0">{{ $trx->entryUser->name }}</dd>
                </dl>

                <p class="small text-body-secondary">
                    Setelah dikonfirmasi, slot {{ $trx->slot->label }} otomatis kosong dan dapat
                    direkomendasikan kepada kendaraan berikutnya.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('parking.exit.store') }}" id="formKeluar">
                        @csrf
                        <input type="hidden" name="plate_number" value="{{ $trx->vehicle->plate_number }}">
                        <button type="submit" class="btn btn-primary btn-lg" id="btnKeluar">
                            <i class="bi bi-check2-circle me-2"></i>Konfirmasi kendaraan keluar
                        </button>
                    </form>
                    <a href="{{ route('parking.exit') }}" class="btn btn-outline-secondary btn-lg">Batal</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-body">
                @include('map._embed')
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Slot kendaraan ini disorot pada peta
    window.simasiMapOptions = { highlightSlotId: {{ $trx->slot_id }} };

    // Cegah klik ganda saat menyimpan
    $('#formKeluar').on('submit', function () {
        $('#btnKeluar').prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan');
    });
</script>
@endpush
