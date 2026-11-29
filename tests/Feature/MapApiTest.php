<?php

namespace Tests\Feature;

use App\Models\Slot;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function sel(array $data, string $kode): array
    {
        $sel = collect($data['cells'])->first(fn ($c) => ($c['slot']['code'] ?? null) === $kode);
        $this->assertNotNull($sel, "Slot {$kode} tidak ada di data peta");

        return $sel;
    }

    public function test_peta_dan_data_peta_dapat_dibuka_tanpa_login(): void
    {
        $this->get('/peta')->assertOk()->assertSee('Peta Parkir');
        $this->getJson('/api/peta')->assertOk();
    }

    public function test_struktur_data_peta_sesuai_denah(): void
    {
        $res = $this->getJson('/api/peta')
            ->assertOk()
            ->assertJsonPath('width', 13)
            ->assertJsonPath('height', 15)
            ->assertJsonCount(195, 'cells');

        $cells = collect($res->json('cells'));

        $this->assertEquals(
            ['road' => 99, 'building' => 37, 'gate' => 1, 'slot' => 58],
            $cells->countBy('type')->all()
        );

        $gerbang = $cells->first(fn ($c) => $c['type'] === 'gate');
        $this->assertSame(7, $gerbang['x']);
        $this->assertSame(0, $gerbang['y']);
    }

    public function test_status_slot_pada_peta_mengikuti_transaksi_dan_status_aktif(): void
    {
        $data = $this->getJson('/api/peta')->json();
        $this->assertSame('occupied', $this->sel($data, 'A-5')['slot']['status']);
        $this->assertSame('available', $this->sel($data, 'A-1')['slot']['status']);

        Slot::whereHas('block', fn ($q) => $q->where('code', 'A'))
            ->where('number', 1)
            ->firstOrFail()
            ->update(['is_active' => false]);

        $data = $this->getJson('/api/peta')->json();
        $this->assertSame('inactive', $this->sel($data, 'A-1')['slot']['status']);
    }

    public function test_ringkasan_peta_sesuai_data_demo(): void
    {
        $this->getJson('/api/peta')
            ->assertJsonPath('summary.total', 58)
            ->assertJsonPath('summary.available', 52)
            ->assertJsonPath('summary.occupied', 6)
            ->assertJsonPath('summary.inactive', 0);
    }

    public function test_peta_publik_tidak_membocorkan_nomor_plat_atau_pemilik(): void
    {
        $isi = $this->getJson('/api/peta')->getContent();

        foreach (Vehicle::pluck('plate_number') as $plat) {
            $this->assertStringNotContainsString($plat, $isi, "Plat {$plat} bocor di data peta");
        }
        $this->assertStringNotContainsString('plate', $isi);
        $this->assertStringNotContainsString('owner', $isi);
    }
}