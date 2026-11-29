<?php

namespace Tests\Feature;

use App\Models\ParkingTransaction;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlateSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function cari(string $plat)
    {
        return $this->getJson(route('search', ['plat' => $plat]));
    }

    public function test_beranda_terbuka_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Cari motor');
    }

    public function test_beranda_tidak_memuat_nomor_plat_apa_pun(): void
    {
        $html = $this->get('/')->getContent();

        foreach (Vehicle::pluck('plate_number') as $plat) {
            $this->assertStringNotContainsString($plat, $html, "Plat {$plat} bocor di beranda");
        }
    }

    public function test_plat_yang_sedang_parkir_ditemukan_beserta_rutenya(): void
    {
        $this->cari('P1234XL')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('slot.code', 'A-5')
            ->assertJsonPath('slot.block_code', 'A')
            ->assertJsonPath('slot.coordinate', '5, 3')
            ->assertJsonPath('distance', 5)
            ->assertJsonPath('instructions', ['Maju (Utara) 2 langkah', 'Kiri (Barat) 3 langkah'])
            ->assertJsonCount(6, 'route');   // gerbang sampai slot
    }

    public function test_plat_dinormalisasi_sebelum_dicari(): void
    {
        foreach (['p1234xl', 'p 1234 xl', 'P-1234-XL', ' P1234XL '] as $plat) {
            $this->cari($plat)->assertJsonPath('slot.code', 'A-5');
        }
    }

    public function test_respons_tidak_membocorkan_data_pribadi(): void
    {
        Vehicle::where('plate_number', 'P1234XL')->update(['owner_name' => 'Nama Rahasia']);

        $res = $this->cari('P1234XL')->assertOk();

        // Hanya kunci yang diizinkan
        $this->assertEqualsCanonicalizing(
            ['found', 'slot', 'distance', 'route', 'instructions'],
            array_keys($res->json())
        );
        $this->assertEqualsCanonicalizing(
            ['id', 'code', 'block_code', 'block_name', 'coordinate'],
            array_keys($res->json('slot'))
        );

        $isi = $res->getContent();
        foreach (['P1234XL', 'Nama Rahasia', 'owner', 'plate', 'entered', 'user', 'petugas'] as $terlarang) {
            $this->assertStringNotContainsString($terlarang, $isi, "Respons memuat '{$terlarang}'");
        }
    }

    public function test_plat_tidak_dikenal_dan_plat_riwayat_menghasilkan_jawaban_yang_sama(): void
    {
        $tidakPernah = $this->cari('B9999ZZ')->assertOk()->assertJsonPath('found', false);
        $sudahKeluar = $this->cari('L1020AB')->assertOk()->assertJsonPath('found', false);   // hanya punya riwayat

        // Tidak boleh ada perbedaan yang bisa dipakai untuk menebak riwayat parkir
        $this->assertSame($tidakPernah->json(), $sudahKeluar->json());
    }

    public function test_kendaraan_tidak_ditemukan_lagi_setelah_keluar(): void
    {
        $trx = ParkingTransaction::active()
            ->whereHas('vehicle', fn ($q) => $q->where('plate_number', 'P1234XL'))
            ->firstOrFail();

        $this->cari('P1234XL')->assertJsonPath('found', true);

        $trx->update([
            'exited_at'    => now(),
            'exit_user_id' => User::firstOrFail()->id,
        ]);

        $this->cari('P1234XL')->assertJsonPath('found', false);
    }

    public function test_plat_kosong_atau_salah_format_ditolak(): void
    {
        $this->cari('abc')->assertStatus(422)->assertJsonValidationErrors(['plat']);
        $this->cari('')->assertStatus(422)->assertJsonValidationErrors(['plat' => 'Nomor plat wajib diisi.']);
        $this->getJson(route('search'))->assertStatus(422)->assertJsonValidationErrors(['plat']);
    }

    public function test_respons_tidak_boleh_disimpan_di_cache(): void
    {
        foreach (['P1234XL', 'B9999ZZ'] as $plat) {
            $header = $this->cari($plat)->headers->get('Cache-Control');

            $this->assertStringContainsString('no-store', $header);
        }
    }

    public function test_pencarian_dibatasi_sepuluh_kali_per_menit(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->cari('B9999ZZ')->assertOk();
        }

        $this->cari('B9999ZZ')->assertStatus(429);
    }
}
