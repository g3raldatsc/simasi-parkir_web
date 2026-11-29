@push('styles')
    <link href="{{ asset('css/simasi-map.css') }}?v={{ filemtime(public_path('css/simasi-map.css')) }}" rel="stylesheet">
@endpush

<div id="peta-galat" class="alert alert-warning py-2 small d-none" role="alert">
    <i class="bi bi-wifi-off me-1"></i>Gagal memuat peta. Mencoba lagi secara otomatis.
</div>

<div id="peta-memuat" class="text-center text-body-secondary py-5">
    <div class="spinner-border spinner-border-sm me-2" role="status"></div>Memuat peta...
</div>

<div id="peta" class="simasi-map" aria-label="Peta area parkir"></div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="sm-legend">
        <span><i class="sm-swatch" style="background:#d1e7dd;border:1px solid #a3cfbb"></i>Kosong</span>
        <span><i class="sm-swatch" style="background:#f8d7da;border:1px solid #f1aeb5"></i>Terisi</span>
        <span><i class="sm-swatch" style="background:repeating-linear-gradient(45deg,#e2e3e5,#e2e3e5 3px,#d3d6d8 3px,#d3d6d8 6px);border:1px solid #c4c8cb"></i>Nonaktif</span>
        <span><i class="sm-swatch" style="background:#0d6efd"></i>Gerbang</span>
        <span><i class="sm-swatch" style="background:#ced4da;border:1px solid #adb5bd"></i>Bangunan</span>
        @if (! empty($showRoute))
            <span><i class="sm-swatch" style="background:#9ec5fe;border:1px solid #6ea8fe"></i>Rute</span>
        @endif
    </div>
    <div id="peta-waktu" class="small text-body-secondary"></div>
</div>

@push('scripts')
    <script src="{{ asset('js/simasi-map.js') }}?v={{ filemtime(public_path('js/simasi-map.js')) }}"></script>
    <script>
        $(function () {
            var url = @json(route('map.data'));

            function muat() {
                $.getJSON(url)
                    .done(function (data) {
                        // Halaman lain dapat menetapkan window.simasiMapOptions (rute, slot sorot)
                        SimasiMap.render('#peta', data, window.simasiMapOptions || {});
                        // Animasi rute hanya diputar sekali, tidak diulang setiap pembaruan
                        if (window.simasiMapOptions) { window.simasiMapOptions.animate = false; }

                        $('#peta-memuat, #peta-galat').addClass('d-none');
                        $('#peta-waktu').text('Diperbarui pukul ' + data.updated_at);
                        $(document).trigger('simasi:peta', [data]);
                    })
                    .fail(function () {
                        $('#peta-memuat').addClass('d-none');
                        $('#peta-galat').removeClass('d-none');
                    });
            }

            muat();
            setInterval(function () {
                if (!document.hidden) { muat(); }
            }, 15000);
        });
    </script>
@endpush
