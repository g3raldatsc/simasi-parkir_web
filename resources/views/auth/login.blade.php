@extends('layouts.auth')

@section('title', 'Login Petugas')

@section('content')
<div class="auth-wrap">

    <section class="auth-hero d-none d-lg-flex">
        <a href="{{ url('/') }}" class="text-decoration-none position-relative" aria-label="Ke beranda">
            <x-logo variant="light" :size="40" />
        </a>

        <div class="position-relative">
            <h2>Parkir lebih tertata.<br><span class="text-accent">Motor lebih mudah ditemukan.</span></h2>
            <p>Sistem Informasi Manajemen dan Navigasi Parkir Terpadu Fasilkom Universitas Jember.</p>
        </div>

        <svg class="auth-route" viewBox="0 0 420 300" fill="none" aria-hidden="true">
            <path class="auth-route-line" pathLength="100" d="M52 270V182H196V94H316"
                  stroke="#fbbf24" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="52" cy="270" r="9" fill="#ffffff"/>
            <rect x="300" y="62" width="32" height="32" rx="8" fill="#fbbf24"/>
        </svg>

        <small class="position-relative opacity-75">
            &copy; {{ date('Y') }} SIMASI-PARKIR
        </small>
    </section>

    <section class="auth-side">
        <div class="auth-card">
            <a href="{{ url('/') }}" class="d-lg-none d-inline-block mb-4" aria-label="Ke beranda"><x-logo /></a>

            <h1 class="h3 mb-1">Selamat datang kembali</h1>
            <p class="text-body-secondary mb-4">Masuk untuk mencatat dan mengelola parkir.</p>

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               autocomplete="username" autofocus required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="current-password" required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePw"
                                aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                </button>
            </form>

            @if (app()->isLocal())
                <div class="demo-box mt-4">
                    <div class="small fw-semibold mb-2">
                        <i class="bi bi-lightning-charge-fill text-warning me-1"></i>Akun demo (hanya tampil di lingkungan lokal)
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary btn-pill demo-fill"
                                data-email="admin@simasi-parkir.test">Isi sebagai Admin</button>
                        <button type="button" class="btn btn-sm btn-outline-primary btn-pill demo-fill"
                                data-email="petugas1@simasi-parkir.test">Isi sebagai Petugas</button>
                    </div>
                </div>
            @endif

            <p class="mt-4 mb-0 small text-center">
                <a href="{{ url('/') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke beranda</a>
            </p>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    $('#togglePw').on('click', function () {
        var $input  = $('#password');
        var tampil  = $input.attr('type') === 'password';

        $input.attr('type', tampil ? 'text' : 'password');
        $(this).attr('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi')
               .find('i').toggleClass('bi-eye bi-eye-slash');
    });

    $('.demo-fill').on('click', function () {
        $('#email').val($(this).data('email'));
        $('#password').val('password').trigger('focus');
    });
</script>
@endpush
