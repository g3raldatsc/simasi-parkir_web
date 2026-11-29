@extends('layouts.public')

@section('title', 'Peta Parkir')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <h1 class="h3 mb-1">Peta Parkir Fasilkom Unej</h1>
        <p class="text-body-secondary">
            Ketersediaan slot diperbarui otomatis setiap 15 detik. Gerbang masuk berada di bagian bawah peta.
        </p>

        <div class="row g-3 mb-3 text-center">
            <div class="col-4">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="small text-body-secondary">Kosong</div>
                    <div class="fs-3 fw-semibold text-success" id="hitung-kosong">-</div>
                </div></div>
            </div>
            <div class="col-4">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="small text-body-secondary">Terisi</div>
                    <div class="fs-3 fw-semibold text-danger" id="hitung-terisi">-</div>
                </div></div>
            </div>
            <div class="col-4">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="small text-body-secondary">Nonaktif</div>
                    <div class="fs-3 fw-semibold text-secondary" id="hitung-nonaktif">-</div>
                </div></div>
            </div>
        </div>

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
    $(document).on('simasi:peta', function (e, data) {
        $('#hitung-kosong').text(data.summary.available);
        $('#hitung-terisi').text(data.summary.occupied);
        $('#hitung-nonaktif').text(data.summary.inactive);
    });
</script>
@endpush