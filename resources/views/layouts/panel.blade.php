<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') | SIMASI-PARKIR</title>
    @include('partials.assets-head')
    @stack('styles')
</head>
<body>
<div class="app-shell">

    <aside class="app-sidebar" data-bs-theme="dark">
        <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="sidebarMenu" aria-label="Menu utama">
            <div class="offcanvas-header">
                <a href="{{ url('/') }}" class="text-decoration-none"><x-logo variant="light" /></a>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                        data-bs-target="#sidebarMenu" aria-label="Tutup"></button>
            </div>
            <div class="sidebar-brand d-none d-lg-block">
                <a href="{{ url('/') }}" class="text-decoration-none"><x-logo variant="light" :size="38" /></a>
            </div>
            <div class="offcanvas-body">
                @include('partials.sidebar')
            </div>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <button class="btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-label="Buka menu">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="topbar-date d-none d-md-flex">
                <i class="bi bi-calendar3"></i>{{ now()->locale('id')->translatedFormat('l, j F Y') }}
            </div>

            @auth
                <div class="dropdown ms-auto">
                    <button class="user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="d-none d-sm-block text-start lh-sm">
                            <span class="d-block fw-semibold small">{{ auth()->user()->name }}</span>
                            <span class="d-block text-body-secondary" style="font-size: .75rem">{{ ucfirst(auth()->user()->role) }}</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header text-truncate" style="max-width: 240px">{{ auth()->user()->email }}</h6></li>
                        <li><a class="dropdown-item" href="{{ url('/peta') }}"><i class="bi bi-map me-2"></i>Peta Publik</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ url('/logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            @endauth
        </header>

        <main class="app-content">
            @hasSection('heading')
                <div class="page-head">
                    <div>
                        <h1 class="page-title">@yield('heading')</h1>
                        @hasSection('subheading')
                            <p class="page-sub">@yield('subheading')</p>
                        @endif
                    </div>
                    <div>@yield('actions')</div>
                </div>
            @endif

            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>

@include('partials.assets-foot')
@stack('scripts')
</body>
</html>
