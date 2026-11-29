<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Laporan') | SIMASI-PARKIR</title>
    @include('partials.assets-head')
    @stack('styles')
</head>
<body class="print-body">

    <div class="print-toolbar no-print">
        <span class="fw-semibold">Pratinjau cetak</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-accent btn-sm" id="btnCetak">
                <i class="bi bi-printer me-1"></i>Cetak
            </button>
            <button type="button" class="btn btn-outline-light btn-sm" id="btnTutup">Tutup</button>
        </div>
    </div>

    <div class="print-sheet">
        @yield('content')
    </div>

    @include('partials.assets-foot')
    <script>
        $('#btnCetak').on('click', function () { window.print(); });
        $('#btnTutup').on('click', function () { window.close(); });
    </script>
    @stack('scripts')
</body>
</html>
