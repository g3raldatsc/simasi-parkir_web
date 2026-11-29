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
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class ParkingTransactionTest extends TestCase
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

    private function slot(string $blok, int $nomor): Slot
    {
        return Slot::with('block')
            ->whereHas('block', fn ($q) => $q->where('code', $blok))
            ->where('number', $nomor)
            ->firstOrFail();
    }

    public function test_data_demo_sesuai_pengujian_laporan_algoritma(): void
    {
        $this->assertSame(18, ParkingTransaction::count());          // 12 selesai + 6 aktif
        $this->assertSame(6, ParkingTransaction::active()->count());

        $aktif = ParkingTransaction::active()->with(['vehicle', 'slot.block'])->get()
            ->mapWithKeys(fn ($t) => [$t->vehicle->plate_number => $t->slot->label]);

        $this->assertEquals([
            'P1234XL' => 'A-5',
            'P2233XJ' => 'A-4',
            'N4563KK' => 'A-3',
            'P9988L'  => 'B-5',
            'M4512HI' => 'D-1',
            'P4567CJ' => 'A-2',
        ], $aktif->all());
    }

    public function test_status_slot_diturunkan_dari_transaksi_aktif(): void
    {
        $this->assertSame(52, Slot::available()->count());           // 58 - 6 terisi

        $this->assertFalse(Slot::available()->whereKey($this->slot('A', 5)->id)->exists());
        $this->assertTrue(Slot::available()->whereKey($this->slot('A', 1)->id)->exists());

        // Slot nonaktif tidak pernah dianggap tersedia
        $a1 = $this->slot('A', 1);
        $a1->update(['is_active' => false]);
        $this->assertFalse(Slot::available()->whereKey($a1->id)->exists());
        $this->assertSame(51, Slot::available()->count());
    }

    public function test_rekomendasi_berikutnya_adalah_b4_setelah_enam_slot_terdekat_terisi(): void
    {
        $this->assertSame('B-4', (new RouteFinder())->recommend()->label);
    }

    public function test_slot_terisi_tidak_dapat_dinonaktifkan_tetapi_slot_kosong_dapat(): void
    {
        $terisi = $this->slot('A', 5);
        $kosong = $this->slot('A', 1);

        $this->actingAs($this->admin())
            ->put(route('slots.update', $terisi), ['is_active' => 0, 'notes' => 'uji'])
            ->assertSessionHasErrors('is_active');
        $this->assertTrue($terisi->fresh()->is_active);

        $this->actingAs($this->admin())
            ->put(route('slots.update', $kosong), ['is_active' => 0, 'notes' => 'uji'])
            ->assertRedirect(route('slots.index'));
        $this->assertFalse($kosong->fresh()->is_active);
    }

    public function test_pengguna_dan_kendaraan_yang_punya_riwayat_tidak_dapat_dihapus(): void
    {
        $petugas   = User::where('email', 'petugas1@simasi-parkir.test')->firstOrFail();
        $kendaraan = Vehicle::where('plate_number', 'P1234XL')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('users.destroy', $petugas))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $petugas->id]);

        $this->actingAs($this->admin())
            ->delete(route('vehicles.destroy', $kendaraan))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('vehicles', ['id' => $kendaraan->id]);
    }
}
