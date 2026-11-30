@extends('layouts.panel')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Selamat datang, ' . auth()->user()->name . '. Berikut kondisi parkir saat ini.')

@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('parking.entry') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-box-arrow-in-right me-1"></i>Catat masuk
        </a>
        <a href="{{ route('parking.exit') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Catat keluar
        </a>
    </div>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="stat-label">Slot aktif</div>
            <div class="stat-value">{{ $parkir['total'] }}</div>
            <div class="stat-note">dari {{ $parkir['semua'] }} slot</div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="stat-label">Terisi</div>
            <div class="stat-value text-danger">{{ $parkir['terisi'] }}</div>
            <div class="progress mt-2" role="progressbar" aria-label="Tingkat keterisian"
                 aria-valuenow="{{ $parkir['persen'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ $parkir['persen'] }}%"></div>
            </div>
            <div class="stat-note">{{ $parkir['persen'] }}% dari slot aktif</div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="stat-label">Kosong</div>
            <div class="stat-value text-success">{{ $parkir['kosong'] }}</div>
            <div class="stat-note">siap dipakai</div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="stat-label">Masuk hari ini</div>
            <div class="stat-value">{{ $parkir['masuk_hari_ini'] }}</div>
            <div class="stat-note">kendaraan</div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 mb-3">Peta parkir</h2>
                @include('map._embed')
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0">Aktivitas terbaru</h2>
                    <a href="{{ route('reports.history') }}" class="small text-decoration-none">Semua riwayat</a>
                </div>

                @forelse ($terbaru as $t)
                    @if ($loop->first)<ul class="activity-list">@endif
                    <li class="activity-item">
                        <div>
                            <span class="plate">{{ $t->vehicle->plate_number }}</span>
                            <div class="small text-body-secondary mt-1">
                                {{ $t->entered_at->locale('id')->diffForHumans() }}
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold">{{ $t->slot->label }}</div>
                            <span class="badge {{ $t->isActive() ? 'text-bg-danger' : 'text-bg-secondary' }}">
                                {{ $t->isActive() ? 'Terparkir' : 'Selesai' }}
                            </span>
                        </div>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    @include('partials.empty', [
                        'icon'  => 'bi-clock-history',
                        'title' => 'Belum ada aktivitas',
                        'text'  => 'Kendaraan yang dicatat masuk akan tampil di sini.',
                    ])
                @endforelse
            </div>
        </div>

        @if ($pengguna)
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Pengguna sistem</h2>
                        <a href="{{ route('users.index') }}" class="small text-decoration-none">Kelola</a>
                    </div>
                    <dl class="row mb-0 small">
                        <dt class="col-7 fw-normal text-body-secondary">Total akun</dt>
                        <dd class="col-5 text-end fw-semibold mb-1">{{ $pengguna['total'] }}</dd>
                        <dt class="col-7 fw-normal text-body-secondary">Akun aktif</dt>
                        <dd class="col-5 text-end fw-semibold mb-1">{{ $pengguna['aktif'] }}</dd>
                        <dt class="col-7 fw-normal text-body-secondary">Admin</dt>
                        <dd class="col-5 text-end fw-semibold mb-1">{{ $pengguna['admin'] }}</dd>
                        <dt class="col-7 fw-normal text-body-secondary">Petugas</dt>
                        <dd class="col-5 text-end fw-semibold mb-0">{{ $pengguna['petugas'] }}</dd>
                    </dl>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
