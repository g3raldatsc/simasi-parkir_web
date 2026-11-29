@php
    $pengguna = auth()->user();
    $admin    = $pengguna && $pengguna->role === 'admin';

    $menu = [
        ['heading' => 'Umum'],
        ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'url' => 'dashboard', 'match' => 'dashboard'],

        ['heading' => 'Operasional'],
        ['label' => 'Kendaraan Masuk',  'icon' => 'bi-box-arrow-in-right', 'url' => 'parkir/masuk',  'match' => 'parkir/masuk*'],
        ['label' => 'Kendaraan Keluar', 'icon' => 'bi-box-arrow-right',    'url' => 'parkir/keluar', 'match' => 'parkir/keluar*'],
        ['label' => 'Daftar Terparkir', 'icon' => 'bi-list-check',         'url' => 'parkir',        'match' => 'parkir'],
        ['label' => 'Data Kendaraan',   'icon' => 'bi-bicycle',            'url' => 'kendaraan',     'match' => 'kendaraan*'],

        ['heading' => 'Laporan'],
        ['label' => 'Riwayat Parkir',    'icon' => 'bi-clock-history', 'url' => 'laporan/riwayat',  'match' => 'laporan/riwayat*'],
        ['label' => 'Okupansi per Blok', 'icon' => 'bi-bar-chart',     'url' => 'laporan/okupansi', 'match' => 'laporan/okupansi*', 'admin' => true],

        ['heading' => 'Administrasi', 'admin' => true],
        ['label' => 'Pengguna', 'icon' => 'bi-people',        'url' => 'users',  'match' => 'users*',  'admin' => true],
        ['label' => 'Blok',     'icon' => 'bi-grid-3x3-gap',  'url' => 'blocks', 'match' => 'blocks*', 'admin' => true],
        ['label' => 'Slot',     'icon' => 'bi-p-square',      'url' => 'slots',  'match' => 'slots*',  'admin' => true],

        ['heading' => 'Situs Publik'],
        ['label' => 'Cari Motor',  'icon' => 'bi-search', 'url' => '/',    'match' => '/'],
        ['label' => 'Peta Parkir', 'icon' => 'bi-map',    'url' => 'peta', 'match' => 'peta'],
    ];
@endphp

<ul class="side-nav">
    @foreach ($menu as $item)
        @continue(($item['admin'] ?? false) && ! $admin)

        @if (isset($item['heading']))
            <li class="side-heading">{{ $item['heading'] }}</li>
        @else
            @php $aktif = request()->is($item['match']); @endphp
            <li>
                <a href="{{ url($item['url']) }}" class="side-link {{ $aktif ? 'active' : '' }}"
                   @if ($aktif) aria-current="page" @endif>
                    <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                </a>
            </li>
        @endif
    @endforeach
</ul>
