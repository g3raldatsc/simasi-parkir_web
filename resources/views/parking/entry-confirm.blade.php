@extends('layouts.panel')

@section('title', 'Rekomendasi Slot')
@section('heading', 'Rekomendasi Slot')
@section('subheading', 'Periksa rute pada peta, lalu konfirmasi setelah kendaraan menempati slot.')

@section('content')
<div class="row g-4">
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <span class="plate fs-5">{{ $plat }}</span>
                    @if ($manual)
                        <span class="badge text-bg-warning">Dipilih manual</span>
                    @else
                        <span class="badge text-bg-primary">Rekomendasi sistem</span>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="slot-hero">{{ $slot->label }}</div>
                    <ul class="list-unstyled small mb-0">
                        <li><span class="text-body-secondary">Blok:</span> {{ $slot->block->code }} - {{ $slot->block->name }}</li>
                        <li><span class="text-body-secondary">Koordinat:</span> ({{ $slot->mapCell->x + 1 }}, {{ $slot->mapCell->y + 1 }})</li>
                        <li><span class="text-body-secondary">Jarak dari gerbang:</span> {{ $jarak }} langkah</li>
                    </ul>
                </div>

                <h2 class="h6">Rute dari gerbang</h2>
                <ol class="route-steps mb-4">
                    @foreach ($instruksi as $langkah)
                        <li>{{ $langkah }}</li>
                    @endforeach
                    <li>Tiba di slot {{ $slot->label }}.</li>
                </ol>

                <div id="slot-berubah" class="alert alert-warning d-none" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Slot ini baru saja terisi atau dinonaktifkan. Muat ulang rekomendasi atau pilih slot lain.
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('parking.entry.store') }}" id="formKonfirmasi">
                        @csrf
                        <input type="hidden" name="plate_number" value="{{ $plat }}">
                        <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                        <button type="submit" class="btn btn-primary btn-lg" id="btnKonfirmasi">
                            <i class="bi bi-check2-circle me-2"></i>Konfirmasi parkir
                        </button>
                    </form>
                    <a href="{{ route('parking.entry') }}" class="btn btn-outline-secondary btn-lg">Batal</a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h6">Pilih slot lain</h2>
                <p class="small text-body-secondary">Gunakan bila kendaraan tidak jadi parkir di slot di atas.</p>

                <form method="POST" action="{{ route('parking.entry.recommend') }}" class="d-flex gap-2">
                    @csrf
                    <input type="hidden" name="plate_number" value="{{ $plat }}">
                    <select name="slot_id" class="form-select" aria-label="Pilih slot">
                        @foreach ($pilihan as $p)
                            <option value="{{ $p['slot']->id }}" @selected($p['slot']->id === $slot->id)>
                                {{ $p['slot']->label }} (jarak {{ $p['jarak'] }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-outline-primary text-nowrap">Tampilkan rute</button>
                </form>

                @if ($manual)
                    <form method="POST" action="{{ route('parking.entry.recommend') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="plate_number" value="{{ $plat }}">
                        <button type="submit" class="btn btn-link p-0">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Kembali ke rekomendasi sistem
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-body">
                @include('map._embed', ['showRoute' => true])
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.simasiMapOptions = {
        route: @json($jalur),
        highlightSlotId: {{ $slot->id }},
        animate: true
    };

    // Setiap pembaruan peta (15 detik): periksa apakah slot masih tersedia
    $(document).on('simasi:peta', function (e, data) {
        var sel = data.cells.find(function (c) { return c.slot && c.slot.id === {{ $slot->id }}; });
        var tersedia = !!sel && sel.slot.status === 'available';

        $('#slot-berubah').toggleClass('d-none', tersedia);
        $('#btnKonfirmasi').prop('disabled', !tersedia);
    });

    // Cegah klik ganda saat menyimpan
    $('#formKonfirmasi').on('submit', function () {
        $('#btnKonfirmasi').prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan');
    });
</script>
@endpush
