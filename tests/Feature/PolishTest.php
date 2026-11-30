<?php

namespace Tests\Feature;

use App\Models\ParkingTransaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('role', User::ROLE_ADMIN)->firstOrFail();
    }

    private function petugas(): User
    {
        return User::where('email', 'petugas1@simasi-parkir.test')->firstOrFail();
    }

    public function test_beranda_memuat_hero_foto_dan_formulir_pencarian(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Cari motormu.')
            ->assertSee('Ikuti rutenya.')
            ->assertSee('img/fasilkom-hero.jpg')
            ->assertSee('img/fasilkom-hero-mobile.jpg')
            ->assertSee('id="formCari"', false)
            ->assertSee('Cari motor');
    }

    public function test_beranda_menjelaskan_tiga_peran_pengguna(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Tanpa akun, langsung cari.')
            ->assertSee('Satu layar untuk masuk dan keluar.')
            ->assertSee('Data dan laporan di satu tempat.');
    }

    public function test_dashboard_menampilkan_angka_ringkasan_dari_sumber_yang_sama_dengan_peta(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('parkir', fn ($p) => $p['semua'] === 58
                && $p['total'] === 58
                && $p['terisi'] === 6
                && $p['kosong'] === 52
                && $p['persen'] === 10);
    }

    public function test_dashboard_admin_menampilkan_aktivitas_terbaru_berurutan_dan_ringkasan_pengguna(): void
    {
        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas terbaru')
            ->assertSeeInOrder(['P4567CJ', 'M4512HI', 'P9988L', 'N4563KK', 'P2233XJ', 'P1234XL'])
            ->assertSee('Pengguna sistem');
    }

    public function test_dashboard_petugas_tidak_melihat_ringkasan_pengguna(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktivitas terbaru')
            ->assertDontSee('Pengguna sistem');
    }

    public function test_daftar_terparkir_yang_kosong_menampilkan_pesan_yang_ramah(): void
    {
        ParkingTransaction::active()->update([
            'exited_at'    => now(),
            'exit_user_id' => $this->petugas()->id,
        ]);

        $this->actingAs($this->petugas())
            ->get(route('parking.index'))
            ->assertOk()
            ->assertSee('Area parkir sedang kosong')
            ->assertSee('Kendaraan yang dicatat masuk akan tampil di sini.');
    }
}
