@extends('layouts.print')

@section('title', 'Laporan Riwayat Parkir')

@section('content')
@php
    $fmt = fn ($tgl) => \Illuminate\Support\Carbon::parse($tgl)->locale('id')->translatedFormat('j F Y');
    $periode = ($f['from'] ? $fmt($f['from']) : 'Awal data') . ' s.d. ' . ($f['to'] ? $fmt($f['to']) : 'Sekarang');
    $statusLabel = ['aktif' => 'Masih parkir', 'selesai' => 'Sudah keluar'][$f['status']] ?? 'Semua status';
@endphp

<div class="print-head">
    <div>
        <x-logo :size="40" />
        <div class="small text-body-secondary mt-2">Fakultas Ilmu Komputer, Universitas Jember</div>
    </div>
    <div class="text-end">
        <h1 class="h4 mb-1">Laporan Riwayat Parkir</h1>
        <div class="small text-body-secondary">
            Dicetak {{ now()->locale('id')->translatedFormat('j F Y, H:i') }} oleh {{ $dicetakOleh }}
        </div>
    </div>
</div>

<dl class="print-meta">
    <div><dt>Periode (waktu masuk)</dt><dd>{{ $periode }}</dd></div>
    <div><dt>Blok</dt><dd>{{ $blokLabel }}</dd></div>
    <div><dt>Status</dt><dd>{{ $statusLabel }}</dd></div>
    <div><dt>Nomor plat</dt><dd>{{ $f['q'] !== '' ? $f['q'] : 'Semua' }}</dd></div>
</dl>

<div class="print-summary">
    <div><span>Total transaksi</span><strong>{{ $ringkasan['total'] }}</strong></div>
    <div><span>Sudah keluar</span><strong>{{ $ringkasan['selesai'] }}</strong></div>
    <div><span>Masih parkir</span><strong>{{ $ringkasan['aktif'] }}</strong></div>
    <div>
        <span>Rata-rata lama parkir</span>
        <strong>{{ $ringkasan['rata_menit'] !== null ? \App\Models\ParkingTransaction::formatDuration($ringkasan['rata_menit']) : '-' }}</strong>
    </div>
</div>

<table class="table table-sm print-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Plat</th>
            <th>Slot</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Lama parkir</th>
            <th>Dicatat masuk</th>
            <th>Dicatat keluar</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($rows as $t)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td class="font-monospace fw-bold">{{ $t->vehicle->plate_number }}</td>
            <td>{{ $t->slot->label }}</td>
            <td>{{ $t->entered_at->format('d/m/Y H:i') }}</td>
            <td>{{ $t->exited_at ? $t->exited_at->format('d/m/Y H:i') : '-' }}</td>
            <td>{{ $t->duration }}{{ $t->isActive() ? ' (berjalan)' : '' }}</td>
            <td>{{ $t->entryUser->name }}</td>
            <td>{{ $t->exitUser?->name ?? '-' }}</td>
            <td>{{ $t->isActive() ? 'Terparkir' : 'Selesai' }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center py-3">Tidak ada transaksi pada filter ini.</td></tr>
    @endforelse
    </tbody>
</table>

@if ($terpotong)
    <p class="small fst-italic">
        Catatan: hanya {{ $maks }} transaksi terbaru yang dicetak. Persempit filter untuk laporan yang lebih lengkap.
    </p>
@endif

<p class="print-foot small text-body-secondary">
    Dokumen ini dihasilkan otomatis oleh SIMASI-PARKIR.
</p>
@endsection
