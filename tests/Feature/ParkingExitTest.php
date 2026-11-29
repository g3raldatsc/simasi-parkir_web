<?php

namespace Tests\Feature;

use App\Models\ParkingTransaction;
use App\Models\Slot;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RouteFinder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParkingExitTest extends TestCase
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

    private function slot(string $blok, int $nomor): Slot
    {
        return Slot::with('block')
            ->whereHas('block', fn ($q) => $q->where('code', $blok))
            ->where('number', $nomor)
            ->firstOrFail();
    }

    private function transaksiAktif(string $plat): ParkingTransaction
    {
        return ParkingTransaction::active()
            ->whereHas('vehicle', fn ($q) => $q->where('plate_number', $plat))
            ->firstOrFail();
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_keluar(): void
    {
        $this->get(route('parking.exit'))->assertRedirect(route('login'));
        $this->post(route('parking.exit.find'), ['plate_number' => 'P1234XL'])->assertRedirect(route('login'));
        $this->post(route('parking.exit.store'), ['plate_number' => 'P1234XL'])->assertRedirect(route('login'));
    }

    public function test_halaman_keluar_menampilkan_semua_kendaraan_yang_sedang_parkir(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('parking.exit'))
            ->assertOk()
            ->assertViewHas('aktif', fn ($aktif) => $aktif->count() === 6)
            ->assertSee('P1234XL')
            ->assertSee('M4512HI')
            ->assertSee('P4567CJ');
    }

    public function test_pencarian_plat_menampilkan_ringkasan_tanpa_mengubah_data(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.exit.find'), ['plate_number' => 'p 1234 xl'])
            ->assertOk()
            ->assertViewIs('parking.exit-confirm')
            ->assertViewHas('trx', fn ($t) => $t->vehicle->plate_number === 'P1234XL' && $t->slot->label === 'A-5')
            ->assertSee('menit');

        $this->assertSame(6, ParkingTransaction::active()->count());
        $this->assertSame(18, ParkingTransaction::count());
    }

    public function test_plat_yang_tidak_terdata_ditolak(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.exit.find'), ['plate_number' => 'b 9999 zz'])
            ->assertRedirect(route('parking.exit'))
            ->assertSessionHasErrors([
                'plate_number' => 'Kendaraan B9999ZZ tidak terdata di area parkir. Periksa kembali nomor plat.',
            ]);
    }

    public function test_kendaraan_yang_hanya_punya_riwayat_tidak_dapat_dicatat_keluar(): void
    {
        // L1020AB pernah parkir (riwayat selesai) tetapi sekarang tidak sedang parkir
        $this->assertDatabaseHas('vehicles', ['plate_number' => 'L1020AB']);

        $this->actingAs($this->petugas())
            ->post(route('parking.exit.store'), ['plate_number' => 'L1020AB'])
            ->assertSessionHasErrors('plate_number');

        $this->assertSame(6, ParkingTransaction::active()->count());
    }

    public function test_format_plat_salah_atau_kosong_ditolak(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.exit.find'), ['plate_number' => 'abc'])
            ->assertRedirect(route('parking.exit'))
            ->assertSessionHasErrors('plate_number');

        $this->actingAs($this->petugas())
            ->post(route('parking.exit.find'), ['plate_number' => ''])
            ->assertSessionHasErrors(['plate_number' => 'Nomor plat wajib diisi.']);
    }

    public function test_konfirmasi_menutup_transaksi_dan_mengosongkan_slot(): void
    {
        $petugas = $this->petugas();
        $a5      = $this->slot('A', 5);
        $aktif   = $this->transaksiAktif('P1234XL');

        $this->assertFalse(Slot::available()->whereKey($a5->id)->exists());

        $this->actingAs($petugas)
            ->post(route('parking.exit.store'), ['plate_number' => 'p 1234 xl'])
            ->assertRedirect(route('parking.exit'))
            ->assertSessionHas('success');

        $aktif->refresh();
        $this->assertNotNull($aktif->exited_at);
        $this->assertSame($petugas->id, $aktif->exit_user_id);
        $this->assertTrue($aktif->exited_at->greaterThanOrEqualTo($aktif->entered_at));

        // Tidak ada baris baru dan tidak ada yang dihapus: hanya transaksi ini yang ditutup
        $this->assertSame(18, ParkingTransaction::count());
        $this->assertSame(5, ParkingTransaction::active()->count());

        // Slot kosong kembali tanpa mengubah tabel slots, dan langsung menjadi rekomendasi terbaik
        $this->assertTrue(Slot::available()->whereKey($a5->id)->exists());
        $this->assertSame('A-5', (new RouteFinder())->recommend()->label);
    }

    public function test_konfirmasi_dua_kali_tidak_membuat_perubahan_ganda(): void
    {
        $petugas = $this->petugas();
        $admin   = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $aktif   = $this->transaksiAktif('P1234XL');

        $this->actingAs($petugas)
            ->post(route('parking.exit.store'), ['plate_number' => 'P1234XL'])
            ->assertSessionHas('success');

        $waktuKeluar = $aktif->fresh()->exited_at;

        // Petugas lain menekan konfirmasi untuk kendaraan yang sama beberapa saat kemudian
        $this->actingAs($admin)
            ->post(route('parking.exit.store'), ['plate_number' => 'P1234XL'])
            ->assertSessionHasErrors('plate_number');

        $aktif->refresh();
        $this->assertSame($petugas->id, $aktif->exit_user_id);
        $this->assertEquals($waktuKeluar, $aktif->exited_at);
    }

    public function test_kendaraan_dapat_masuk_lagi_setelah_keluar(): void
    {
        $petugas = $this->petugas();
        $a5      = $this->slot('A', 5);

        $this->actingAs($petugas)
            ->post(route('parking.exit.store'), ['plate_number' => 'P1234XL'])
            ->assertSessionHas('success');

        $this->actingAs($petugas)
            ->post(route('parking.entry.store'), ['plate_number' => 'P1234XL', 'slot_id' => $a5->id])
            ->assertRedirect(route('parking.entry'))
            ->assertSessionHas('success');

        $this->assertSame(6, ParkingTransaction::active()->count());

        // Satu kendaraan, banyak riwayat: dua yang lama ditambah satu yang baru
        $this->assertSame(3, Vehicle::where('plate_number', 'P1234XL')->firstOrFail()->transactions()->count());
    }
}
