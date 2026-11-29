<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') | SIMASI-PARKIR</title>
    @include('partials.assets-head')
    @stack('styles')
</head>
<body>
    @yield('content')

    @include('partials.assets-foot')
    @stack('scripts')
</body>
</html>
