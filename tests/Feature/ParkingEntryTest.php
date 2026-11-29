<?php

namespace Tests\Feature;

use App\Models\ParkingTransaction;
use App\Models\Slot;
use App\Models\User;
use App\Services\RouteFinder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParkingEntryTest extends TestCase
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

    public function test_tamu_tidak_dapat_mengakses_halaman_kendaraan_masuk(): void
    {
        $this->get(route('parking.entry'))->assertRedirect(route('login'));
        $this->post(route('parking.entry.recommend'), ['plate_number' => 'B1234ZZ'])
            ->assertRedirect(route('login'));
        $this->post(route('parking.entry.store'), ['plate_number' => 'B1234ZZ', 'slot_id' => 1])
            ->assertRedirect(route('login'));
    }

    public function test_petugas_dan_admin_dapat_membuka_formulir(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($this->petugas())->get(route('parking.entry'))
            ->assertOk()->assertSee('Cari slot terbaik');
        $this->actingAs($admin)->get(route('parking.entry'))->assertOk();
    }

    public function test_rekomendasi_menampilkan_slot_terdekat_tanpa_menyimpan_data(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => 'b 1234 zz'])
            ->assertOk()
            ->assertViewIs('parking.entry-confirm')
            ->assertViewHas('plat', 'B1234ZZ')
            ->assertViewHas('slot', fn ($slot) => $slot->label === 'B-4')
            ->assertViewHas('jarak', 8)
            ->assertViewHas('manual', false);

        // Rekomendasi tidak boleh menyimpan apa pun
        $this->assertSame(18, ParkingTransaction::count());
        $this->assertDatabaseMissing('vehicles', ['plate_number' => 'B1234ZZ']);
    }

    public function test_slot_pilihan_manual_dihormati_bila_masih_tersedia(): void
    {
        $d2 = $this->slot('D', 2);

        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => 'B1234ZZ', 'slot_id' => $d2->id])
            ->assertOk()
            ->assertViewHas('slot', fn ($slot) => $slot->label === 'D-2')
            ->assertViewHas('manual', true);
    }

    public function test_slot_pilihan_yang_sudah_terisi_diganti_rekomendasi_sistem(): void
    {
        $a5 = $this->slot('A', 5);   // sedang terisi pada data demo

        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => 'B1234ZZ', 'slot_id' => $a5->id])
            ->assertOk()
            ->assertViewHas('slot', fn ($slot) => $slot->label === 'B-4')
            ->assertViewHas('manual', false)
            ->assertSee('tidak tersedia');
    }

    public function test_plat_yang_format_atau_isinya_salah_ditolak(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => 'abc'])
            ->assertRedirect(route('parking.entry'))
            ->assertSessionHasErrors('plate_number');

        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => ''])
            ->assertSessionHasErrors(['plate_number' => 'Nomor plat wajib diisi.']);
    }

    public function test_plat_yang_sedang_terparkir_ditolak_walau_ditulis_dengan_spasi(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => 'p 1234 xl'])
            ->assertSessionHasErrors([
                'plate_number' => 'Kendaraan P1234XL sedang terparkir di A-5. Catat kendaraan keluar terlebih dahulu.',
            ]);
    }

    public function test_konfirmasi_membuat_transaksi_dan_menggeser_rekomendasi_berikutnya(): void
    {
        $b4      = $this->slot('B', 4);
        $petugas = $this->petugas();

        $this->actingAs($petugas)
            ->post(route('parking.entry.store'), ['plate_number' => 'B 1234 ZZ', 'slot_id' => $b4->id])
            ->assertRedirect(route('parking.entry'))
            ->assertSessionHas('success');

        $trx = ParkingTransaction::active()
            ->whereHas('vehicle', fn ($q) => $q->where('plate_number', 'B1234ZZ'))
            ->firstOrFail();

        $this->assertSame($b4->id, $trx->slot_id);
        $this->assertSame($petugas->id, $trx->entry_user_id);
        $this->assertNotNull($trx->entered_at);
        $this->assertNull($trx->exited_at);

        $this->assertSame(7, ParkingTransaction::active()->count());
        $this->assertFalse(Slot::available()->whereKey($b4->id)->exists());
        $this->assertSame('D-2', (new RouteFinder())->recommend()->label);
    }

    public function test_konfirmasi_ke_slot_yang_baru_terisi_menampilkan_rekomendasi_baru(): void
    {
        $a5 = $this->slot('A', 5);   // terisi sejak data demo, meniru petugas lain yang lebih dulu

        $this->actingAs($this->petugas())
            ->post(route('parking.entry.store'), ['plate_number' => 'B1234ZZ', 'slot_id' => $a5->id])
            ->assertOk()
            ->assertViewIs('parking.entry-confirm')
            ->assertViewHas('slot', fn ($slot) => $slot->label === 'B-4')
            ->assertSee('baru saja terisi');

        $this->assertSame(6, ParkingTransaction::active()->count());
        $this->assertDatabaseMissing('vehicles', ['plate_number' => 'B1234ZZ']);
    }

    public function test_konfirmasi_tanpa_slot_ditolak(): void
    {
        $this->actingAs($this->petugas())
            ->post(route('parking.entry.store'), ['plate_number' => 'B1234ZZ'])
            ->assertSessionHasErrors(['slot_id' => 'Slot parkir wajib dipilih.']);
    }

    public function test_area_penuh_menampilkan_pesan_dan_tidak_ada_rekomendasi(): void
    {
        Slot::query()->update(['is_active' => false]);

        $this->actingAs($this->petugas())
            ->post(route('parking.entry.recommend'), ['plate_number' => 'B1234ZZ'])
            ->assertRedirect(route('parking.entry'))
            ->assertSessionHasErrors('plate_number');
    }
}
