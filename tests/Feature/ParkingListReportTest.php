<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParkingListReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function petugas(): User
    {
        return User::where('email', 'petugas1@simasi-parkir.test')->firstOrFail();
    }

    private function blokId(string $kode): int
    {
        return Block::where('code', $kode)->value('id');
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get(route('parking.index'))->assertRedirect(route('login'));
        $this->get(route('reports.history'))->assertRedirect(route('login'));
        $this->get(route('reports.history.print'))->assertRedirect(route('login'));
    }

    public function test_petugas_dan_admin_dapat_membuka_daftar_dan_riwayat(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        foreach ([$this->petugas(), $admin] as $pengguna) {
            $this->actingAs($pengguna)->get(route('parking.index'))->assertOk()->assertSee('Daftar Terparkir');
            $this->actingAs($pengguna)->get(route('reports.history'))->assertOk()->assertSee('Riwayat Parkir');
            $this->actingAs($pengguna)->get(route('reports.history.print'))->assertOk();
        }
    }

    public function test_daftar_terparkir_menampilkan_enam_kendaraan_dan_ringkasan(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('parking.index'))
            ->assertOk()
            ->assertViewHas('aktif', fn ($a) => $a->count() === 6)
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 6 && $r['kosong'] === 52)
            ->assertSee('P1234XL')
            ->assertSee('M4512HI');
    }

    public function test_daftar_terparkir_dapat_difilter_per_blok(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('parking.index', ['blok' => $this->blokId('A')]))
            ->assertViewHas('aktif', fn ($a) => $a->count() === 4);   // A-2, A-3, A-4, A-5

        $this->actingAs($this->petugas())
            ->get(route('parking.index', ['blok' => $this->blokId('D')]))
            ->assertViewHas('aktif', fn ($a) => $a->count() === 1);   // D-1
    }

    public function test_riwayat_bawaan_menampilkan_tujuh_hari_terakhir_dengan_ringkasan(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('reports.history'))
            ->assertOk()
            ->assertViewHas('riwayat', fn ($p) => $p->total() === 18 && $p->count() === 15)
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 18
                && $r['aktif'] === 6
                && $r['selesai'] === 12
                && $r['rata_menit'] === 229);   // 2745 menit dibagi 12 transaksi selesai
    }

    public function test_filter_status(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('reports.history', ['from' => '', 'to' => '', 'status' => 'aktif']))
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 6 && $r['selesai'] === 0);

        $this->actingAs($this->petugas())
            ->get(route('reports.history', ['from' => '', 'to' => '', 'status' => 'selesai']))
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 12 && $r['aktif'] === 0);
    }

    public function test_filter_blok_dan_plat(): void
    {
        // Blok A: dua riwayat (A-5, A-3) dan empat transaksi aktif (A-5, A-4, A-3, A-2)
        $this->actingAs($this->petugas())
            ->get(route('reports.history', ['block' => $this->blokId('A')]))
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 6);

        // Plat dicari tanpa peduli spasi dan huruf besar: P1234XL punya satu riwayat dan satu transaksi aktif
        $this->actingAs($this->petugas())
            ->get(route('reports.history', ['q' => 'p 1234']))
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 2 && $r['aktif'] === 1);
    }

    public function test_filter_tanggal(): void
    {
        // Tiga riwayat dicatat masuk tepat dua hari lalu (P1234XL, P3344EF, B5566GH)
        $duaHariLalu = now()->subDays(2)->toDateString();

        $this->actingAs($this->petugas())
            ->get(route('reports.history', ['from' => $duaHariLalu, 'to' => $duaHariLalu]))
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 3);

        // Rentang tanpa data
        $this->actingAs($this->petugas())
            ->get(route('reports.history', [
                'from' => now()->subDays(100)->toDateString(),
                'to'   => now()->subDays(50)->toDateString(),
            ]))
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 0 && $r['rata_menit'] === null)
            ->assertSee('Tidak ada transaksi yang cocok');
    }

    public function test_tanggal_akhir_sebelum_tanggal_awal_ditolak(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('reports.history', ['from' => '2026-11-20', 'to' => '2026-11-10']))
            ->assertRedirect(route('reports.history'))
            ->assertSessionHasErrors(['to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
    }

    public function test_halaman_cetak_memuat_seluruh_baris_tanpa_paginasi(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('reports.history.print'))
            ->assertOk()
            ->assertViewIs('reports.history-print')
            ->assertViewHas('rows', fn ($r) => $r->count() === 18)   // halaman layar hanya 15 per halaman
            ->assertViewHas('terpotong', false)
            ->assertSee('Laporan Riwayat Parkir')
            ->assertSee('Semua blok');
    }
}
