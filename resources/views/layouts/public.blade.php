<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') | SIMASI-PARKIR Fasilkom Unej</title>
    @include('partials.assets-head')
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">

    <nav class="navbar navbar-expand-md pub-nav sticky-top">
        <div class="container">
            <a class="navbar-brand me-4" href="{{ url('/') }}" aria-label="SIMASI-PARKIR, ke beranda">
                <x-logo />
            </a>
            <button class="navbar-toggler border-0 px-2" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPublik" aria-controls="menuPublik"
                    aria-expanded="false" aria-label="Buka menu">
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="menuPublik">
                <ul class="navbar-nav me-auto gap-md-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">Cari Motor</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('peta') ? 'active' : '' }}" href="{{ url('/peta') }}">Peta Parkir</a>
                    </li>
                </ul>
                <div class="mt-3 mt-md-0">
                    @auth
                        <a class="btn btn-primary btn-sm btn-pill px-3" href="{{ url('/dashboard') }}">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    @else
                        <a class="btn btn-primary btn-sm btn-pill px-3" href="{{ url('/login') }}">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login Petugas
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    @hasSection('hero')
        @if (session()->hasAny(['success', 'error']))
            <div class="container pt-3">@include('partials.alerts')</div>
        @endif
        @yield('hero')
    @endif

    <main class="flex-grow-1 py-4 py-md-5">
        <div class="container">
            @hasSection('hero')
            @else
                @include('partials.alerts')
            @endif
            @yield('content')
        </div>
    </main>

    <footer class="pub-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <x-logo variant="light" :size="30" />
                <div class="mt-2">Sistem informasi manajemen dan navigasi parkir terpadu<br class="d-none d-md-inline"> Fasilkom Universitas Jember.</div>
            </div>
            <div class="text-md-end">
                &copy; {{ date('Y') }} SIMASI-PARKIR<br>
                Proyek Pemrograman Berbasis Website, Informatika Unej
            </div>
        </div>
    </footer>

    @include('partials.assets-foot')
    @stack('scripts')
</body>
</html>
