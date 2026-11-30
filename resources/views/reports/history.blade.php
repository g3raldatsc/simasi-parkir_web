@extends('layouts.panel')

@section('title', 'Riwayat Parkir')
@section('heading', 'Riwayat Parkir')
@section('subheading', 'Seluruh transaksi kendaraan masuk dan keluar. Rentang tanggal mengacu pada waktu masuk.')

@section('actions')
    <a href="{{ $cetakUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-printer me-1"></i>Cetak laporan
    </a>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.history') }}" class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-2">
                <label for="from" class="form-label">Dari tanggal</label>
                <input type="date" id="from" name="from" value="{{ old('from', $f['from']) }}"
                       class="form-control @error('from') is-invalid @enderror">
                @error('from') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="to" class="form-label">Sampai tanggal</label>
                <input type="date" id="to" name="to" value="{{ old('to', $f['to']) }}"
                       class="form-control @error('to') is-invalid @enderror">
                @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="block" class="form-label">Blok</label>
                <select id="block" name="block" class="form-select @error('block') is-invalid @enderror">
                    <option value="">Semua blok</option>
                    @foreach ($blocks as $b)
                        <option value="{{ $b->id }}" @selected((int) old('block', $f['block']) === $b->id)>
                            {{ $b->code }} - {{ $b->name }}
                        </option>
                    @endforeach
                </select>
                @error('block') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                    <option value="">Semua status</option>
                    <option value="aktif"   @selected(old('status', $f['status']) === 'aktif')>Masih parkir</option>
                    <option value="selesai" @selected(old('status', $f['status']) === 'selesai')>Sudah keluar</option>
                </select>
                @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="q" class="form-label">Nomor plat</label>
                <input type="search" id="q" name="q" value="{{ old('q', $f['q']) }}" maxlength="15"
                       class="form-control @error('q') is-invalid @enderror" placeholder="P1234">
                @error('q') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Terapkan
                </button>
                <a href="{{ route('reports.history') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-body-secondary me-1">Rentang cepat:</span>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.history', ['from' => now()->toDateString(), 'to' => now()->toDateString()]) }}">Hari ini</a>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.history', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}">7 hari</a>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.history', ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}">30 hari</a>
            <a class="btn btn-sm btn-outline-primary btn-pill"
               href="{{ route('reports.history', ['from' => '', 'to' => '']) }}">Semua waktu</a>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Total transaksi</div>
            <div class="fs-2 fw-semibold">{{ $ringkasan['total'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Sudah keluar</div>
            <div class="fs-2 fw-semibold">{{ $ringkasan['selesai'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Masih parkir</div>
            <div class="fs-2 fw-semibold text-danger">{{ $ringkasan['aktif'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">Rata-rata lama parkir</div>
            <div class="fs-4 fw-semibold">
                {{ $ringkasan['rata_menit'] !== null ? \App\Models\ParkingTransaction::formatDuration($ringkasan['rata_menit']) : '-' }}
            </div>
            <div class="small text-body-secondary">transaksi yang sudah keluar</div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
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
                @forelse ($riwayat as $t)
                    <tr>
                        <td>{{ $riwayat->firstItem() + $loop->index }}</td>
                        <td><span class="plate">{{ $t->vehicle->plate_number }}</span></td>
                        <td class="fw-semibold">{{ $t->slot->label }}</td>
                        <td class="text-nowrap">{{ $t->entered_at->format('d/m/Y H:i') }}</td>
                        <td class="text-nowrap">{{ $t->exited_at ? $t->exited_at->format('d/m/Y H:i') : '-' }}</td>
                        <td class="text-nowrap">
                            {{ $t->duration }}
                            @if ($t->isActive()) <span class="small text-body-secondary">(berjalan)</span> @endif
                        </td>
                        <td>{{ $t->entryUser->name }}</td>
                        <td>{{ $t->exitUser?->name ?? '-' }}</td>
                        <td>
                            @if ($t->isActive())
                                <span class="badge text-bg-danger">Terparkir</span>
                            @else
                                <span class="badge text-bg-secondary">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="p-0">
                            @include('partials.empty', [
                                'icon'  => 'bi-funnel',
                                'title' => 'Tidak ada transaksi yang cocok dengan filter',
                                'text'  => 'Coba perluas rentang tanggal atau kosongkan filter lainnya.',
                            ])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $riwayat->links() }}
        </div>
    </div>
</div>
@endsection
