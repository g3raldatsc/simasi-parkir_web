@extends('layouts.public')

@section('title', 'Cari Lokasi Motor')

@section('hero')
<section class="hero">
    <picture class="hero-photo" aria-hidden="true">
        <source media="(max-width: 767.98px)" srcset="{{ asset('img/fasilkom-hero-mobile.jpg') }}">
        <img src="{{ asset('img/fasilkom-hero.jpg') }}" alt="" width="1920" height="1080"
             fetchpriority="high" onerror="this.closest('picture').remove()">
    </picture>

    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="hero-eyebrow">Fakultas Ilmu Komputer, Universitas Jember</p>

            <h1 class="hero-title">
                <span class="hero-accent">Cari motormu.</span><br>
                Ikuti rutenya.
            </h1>
            <p class="hero-lead">
                Masukkan nomor plat untuk melihat blok dan slot motormu, lengkap dengan rute dari gerbang.
                Slot yang masih kosong juga bisa dilihat di peta.
            </p>

            <form id="formCari" class="hero-search" novalidate>
                <label for="plat" class="visually-hidden">Nomor plat kendaraan</label>
                <input type="text" id="plat" name="plat" maxlength="15" autocomplete="off" required
                       class="form-control form-control-lg plate-input" placeholder="B1234CD">
                <button type="submit" class="btn btn-primary btn-lg btn-pill px-4" id="btnCari">
                    <i class="bi bi-search me-2"></i>Cari motor
                </button>
            </form>
            <p class="hero-hint">Contoh: B1234CD. Spasi dan tanda hubung tidak berpengaruh.</p>

            <div class="hero-live">
                <span class="live-dot" aria-hidden="true"></span>
                <span><strong id="stat-kosong">-</strong> slot kosong</span>
                <span class="live-sep" aria-hidden="true"></span>
                <span><strong id="stat-terisi">-</strong> terisi</span>
            </div>
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="row g-4" id="hasil-peta">
    <div class="col-lg-5">
        <div id="hasilCari" aria-live="polite">

            <div id="state-idle" class="card">
                <div class="card-body p-4">
                    <h2 class="h6 mb-3">Cara memakai</h2>
                    <ol class="route-steps mb-3">
                        <li>Ketik nomor plat motor yang tadi diparkir.</li>
                        <li>Lihat blok dan nomor slot motormu.</li>
                        <li>Ikuti rute dari gerbang yang tampil pada peta.</li>
                    </ol>
                    <p class="small text-body-secondary mb-0">
                        <i class="bi bi-shield-check me-1"></i>
                        Yang ditampilkan hanya blok dan nomor slot. Nama pemilik dan waktu masuk tidak pernah dibuka.
                    </p>
                </div>
            </div>

            <div id="state-loading" class="card d-none">
                <div class="card-body text-center py-5 text-body-secondary">
                    <span class="spinner-border spinner-border-sm me-2"></span>Mencari motor...
                </div>
            </div>

            <div id="state-found" class="card d-none">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="slot-hero" id="r-slot"></div>
                        <div>
                            <div class="fw-semibold">Motormu ada di sini</div>
                            <div class="small text-body-secondary" id="r-block"></div>
                        </div>
                    </div>
                    <ul class="list-unstyled small mb-3">
                        <li><span class="text-body-secondary">Koordinat:</span> <span id="r-coord"></span></li>
                        <li><span class="text-body-secondary">Jarak dari gerbang:</span> <span id="r-dist"></span> langkah</li>
                    </ul>
                    <h2 class="h6">Rute dari gerbang</h2>
                    <ol class="route-steps mb-3" id="r-steps"></ol>
                    <p class="small text-body-secondary mb-0">Slot disorot pada peta, lengkap dengan rutenya.</p>
                </div>
            </div>

            <div id="state-notfound" class="card d-none">
                <div class="card-body p-4">
                    <div class="d-flex gap-3">
                        <i class="bi bi-question-circle fs-2 text-body-secondary"></i>
                        <div>
                            <div class="fw-semibold" id="r-pesan"></div>
                            <p class="small text-body-secondary mb-0 mt-2">
                                Periksa kembali nomor plat. Motor yang sudah keluar, atau yang belum dicatat petugas
                                saat masuk, tidak akan muncul di sini.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div id="state-pesan" class="alert alert-warning d-none mb-0" role="alert"></div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                @include('map._embed', ['showRoute' => true])
            </div>
        </div>
    </div>
</div>

<section class="mt-5 pt-4">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="role-item">
                <div class="role-tag">Mahasiswa</div>
                <h3>Tanpa akun, langsung cari.</h3>
                <p>Masukkan nomor plat untuk melihat blok dan slot motormu. Peta menunjukkan slot yang masih kosong dan diperbarui otomatis.</p>
                <a href="{{ route('map') }}" class="link-arrow">Lihat peta parkir <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="role-item">
                <div class="role-tag">Petugas parkir</div>
                <h3>Satu layar untuk masuk dan keluar.</h3>
                <p>Sistem merekomendasikan slot kosong terdekat dari gerbang beserta rutenya. Petugas tinggal mengonfirmasi.</p>
                @auth
                    <a href="{{ route('parking.entry') }}" class="link-arrow">Catat kendaraan masuk <i class="bi bi-arrow-right ms-1"></i></a>
                @else
                    <a href="{{ route('login') }}" class="link-arrow">Login petugas <i class="bi bi-arrow-right ms-1"></i></a>
                @endauth
            </div>
        </div>
        <div class="col-md-4">
            <div class="role-item">
                <div class="role-tag">Admin</div>
                <h3>Data dan laporan di satu tempat.</h3>
                <p>Kelola pengguna, blok, dan slot, lalu baca riwayat parkir serta okupansi tiap blok.</p>
                @auth
                    <a href="{{ route('dashboard') }}" class="link-arrow">Buka dashboard <i class="bi bi-arrow-right ms-1"></i></a>
                @else
                    <a href="{{ route('login') }}" class="link-arrow">Login admin <i class="bi bi-arrow-right ms-1"></i></a>
                @endauth
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $(function () {
        var urlCari  = @json(route('search'));
        var peta     = null;                       // data peta terakhir dari pembaruan otomatis
        var $btn     = $('#btnCari');
        var labelBtn = $btn.html();
        var kurangGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Hanya satu keadaan yang tampil pada satu waktu
        function tampilkan(id) {
            $('#hasilCari > [id^="state-"]').addClass('d-none');
            $('#' + id).removeClass('d-none');
        }

        // Menyorot slot dan rute pada peta. Argumen null berarti peta kembali polos.
        function sorotPeta(opsi) {
            window.simasiMapOptions = opsi;
            if (peta) {
                SimasiMap.render('#peta', peta, opsi || {});
                if (opsi) { opsi.animate = false; }   // animasi hanya diputar sekali
            }
        }

        function ditemukan(res) {
            $('#r-slot').text(res.slot.code);
            $('#r-block').text(res.slot.block_code + ' - ' + res.slot.block_name);
            $('#r-coord').text('(' + res.slot.coordinate + ')');
            $('#r-dist').text(res.distance);

            var $daftar = $('#r-steps').empty();
            res.instructions.forEach(function (teks) {
                $('<li>').text(teks).appendTo($daftar);
            });
            $('<li>').text('Tiba di slot ' + res.slot.code + '.').appendTo($daftar);

            tampilkan('state-found');
            sorotPeta({ highlightSlotId: res.slot.id, route: res.route, animate: !kurangGerak });
        }

        function tampilPesan(teks) {
            $('#state-pesan').text(teks);
            tampilkan('state-pesan');
            sorotPeta(null);
        }

        // Pembaruan peta (tiap 15 detik) sekaligus memperbarui angka ketersediaan di hero
        $(document).on('simasi:peta', function (e, data) {
            peta = data;
            $('#stat-kosong').text(data.summary.available);
            $('#stat-terisi').text(data.summary.occupied);
        });

        // Rapikan plat saat kolom ditinggalkan. Server tetap menormalisasi ulang.
        $('#plat').on('blur', function () {
            $(this).val($(this).val().replace(/[^A-Za-z0-9]/g, '').toUpperCase());
        });

        $('#formCari').on('submit', function (e) {
            e.preventDefault();

            $btn.prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm me-2"></span>Mencari');
            tampilkan('state-loading');

            $.getJSON(urlCari, { plat: $('#plat').val() })
                .done(function (res) {
                    if (res.found) {
                        ditemukan(res);
                    } else {
                        $('#r-pesan').text(res.message);
                        tampilkan('state-notfound');
                        sorotPeta(null);
                    }
                })
                .fail(function (xhr) {
                    var teks = 'Pencarian gagal. Periksa koneksi lalu coba lagi.';

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        teks = xhr.responseJSON.errors.plat[0];
                    } else if (xhr.status === 429) {
                        var detik = xhr.getResponseHeader('Retry-After') || 60;
                        teks = 'Terlalu banyak pencarian. Coba lagi dalam ' + detik + ' detik.';
                    }

                    tampilPesan(teks);
                })
                .always(function () {
                    $btn.prop('disabled', false).html(labelBtn);
                    document.getElementById('hasil-peta').scrollIntoView({
                        behavior: kurangGerak ? 'auto' : 'smooth',
                        block: 'start'
                    });
                });
        });
    });
</script>
@endpush
