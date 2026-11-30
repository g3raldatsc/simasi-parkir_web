<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Slot;
use App\Models\User;
use App\Services\OccupancyReport;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OccupancyReportTest extends TestCase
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

    private function bangun(?string $from = null, ?string $to = null): array
    {
        return app(OccupancyReport::class)->build($from, $to);
    }

    private function baris(array $data, string $kode): array
    {
        return $data['rows']->firstWhere('kode', $kode);
    }

    // Membaca isi CSV menjadi larik baris (BOM dibuang)
    private function urai(string $csv): array
    {
        $isi = substr($csv, 3);

        return array_map(
            fn ($b) => str_getcsv($b, ';', '"', ''),
            preg_split('/\r\n|\n/', trim($isi))
        );
    }

    public function test_hanya_admin_dapat_mengakses_laporan_okupansi(): void
    {
        $this->get(route('reports.occupancy'))->assertRedirect(route('login'));
        $this->get(route('reports.occupancy.export'))->assertRedirect(route('login'));

        $this->actingAs($this->petugas())->get(route('reports.occupancy'))->assertForbidden();
        $this->actingAs($this->petugas())->get(route('reports.occupancy.export'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('reports.occupancy'))->assertOk();
    }

    public function test_kondisi_slot_per_blok_sesuai_data_demo(): void
    {
        $data = $this->bangun();

        $this->assertCount(11, $data['rows']);

        $a = $this->baris($data, 'A');   // A-2, A-3, A-4, A-5 terisi
        $this->assertSame(5, $a['total']);
        $this->assertSame(5, $a['aktif']);
        $this->assertSame(0, $a['nonaktif']);
        $this->assertSame(4, $a['terisi']);
        $this->assertSame(1, $a['kosong']);
        $this->assertEquals(80.0, $a['persen']);

        $b = $this->baris($data, 'B');   // hanya B-5
        $this->assertSame(1, $b['terisi']);
        $this->assertEquals(20.0, $b['persen']);

        $c = $this->baris($data, 'C');   // tidak ada yang terisi, tetapi tetap 0,0% (bukan kosong)
        $this->assertSame(0, $c['terisi']);
        $this->assertEquals(0.0, $c['persen']);

        $k = $this->baris($data, 'K');
        $this->assertSame(8, $k['total']);
        $this->assertSame(8, $k['kosong']);

        $t = $data['total'];
        $this->assertSame(58, $t['total']);
        $this->assertSame(58, $t['aktif']);
        $this->assertSame(6, $t['terisi']);
        $this->assertSame(52, $t['kosong']);
        $this->assertEquals(10.3, $t['persen']);
    }

    public function test_pemakaian_semua_waktu_dan_blok_tersibuk(): void
    {
        $data = $this->bangun();   // tanpa batas tanggal

        $this->assertSame(18, $data['total']['transaksi']);
        $this->assertSame(229, $data['total']['rata_menit']);   // 2745 menit dibagi 12 transaksi selesai

        $a = $this->baris($data, 'A');   // dua riwayat (225 dan 160 menit) dan empat transaksi aktif
        $this->assertSame(6, $a['transaksi']);
        $this->assertSame(193, $a['rata_menit']);                // rata-rata 192,5 dibulatkan

        $d = $this->baris($data, 'D');   // hanya satu transaksi aktif, belum ada yang selesai
        $this->assertSame(1, $d['transaksi']);
        $this->assertNull($d['rata_menit']);

        $this->assertSame('A', $data['busiest']['kode']);
        $this->assertSame(6, $data['busiest']['transaksi']);
    }

    public function test_filter_periode_mengubah_pemakaian_tetapi_tidak_kondisi_slot(): void
    {
        // Tiga riwayat dicatat masuk tepat dua hari lalu: A-5, F-1, dan G-4
        $duaHariLalu = now()->subDays(2)->toDateString();
        $data = $this->bangun($duaHariLalu, $duaHariLalu);

        $this->assertSame(3, $data['total']['transaksi']);
        $this->assertSame(1, $this->baris($data, 'A')['transaksi']);
        $this->assertSame(1, $this->baris($data, 'F')['transaksi']);
        $this->assertSame(1, $this->baris($data, 'G')['transaksi']);
        $this->assertSame(0, $this->baris($data, 'B')['transaksi']);
        $this->assertSame(225, $this->baris($data, 'A')['rata_menit']);

        // Kondisi slot saat ini tidak terpengaruh filter tanggal
        $this->assertSame(6, $data['total']['terisi']);
        $this->assertSame(52, $data['total']['kosong']);

        // Rentang tanpa data
        $kosong = $this->bangun(now()->subDays(100)->toDateString(), now()->subDays(50)->toDateString());
        $this->assertSame(0, $kosong['total']['transaksi']);
        $this->assertNull($kosong['total']['rata_menit']);
        $this->assertNull($kosong['busiest']);
    }

    public function test_slot_nonaktif_tidak_dihitung_dalam_persentase(): void
    {
        Slot::whereHas('block', fn ($q) => $q->where('code', 'A'))
            ->where('number', 1)
            ->firstOrFail()
            ->update(['is_active' => false]);

        $data = $this->bangun();
        $a = $this->baris($data, 'A');

        $this->assertSame(5, $a['total']);
        $this->assertSame(4, $a['aktif']);
        $this->assertSame(1, $a['nonaktif']);
        $this->assertSame(4, $a['terisi']);
        $this->assertSame(0, $a['kosong']);
        $this->assertEquals(100.0, $a['persen']);

        $this->assertSame(57, $data['total']['aktif']);
        $this->assertSame(1, $data['total']['nonaktif']);
    }

    public function test_blok_tanpa_slot_aktif_tidak_menimbulkan_pembagian_nol(): void
    {
        Slot::whereHas('block', fn ($q) => $q->where('code', 'K'))->update(['is_active' => false]);

        $data = $this->bangun();
        $k = $this->baris($data, 'K');

        $this->assertSame(0, $k['aktif']);
        $this->assertSame(8, $k['nonaktif']);
        $this->assertNull($k['persen']);
        $this->assertEquals(12.0, $data['total']['persen']);   // 6 terisi dari 50 slot aktif

        // Halaman tetap tampil walau ada persentase kosong
        $this->actingAs($this->admin())->get(route('reports.occupancy'))->assertOk();
    }

    public function test_tanggal_akhir_sebelum_tanggal_awal_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->get(route('reports.occupancy', ['from' => '2026-11-20', 'to' => '2026-11-10']))
            ->assertRedirect(route('reports.occupancy'))
            ->assertSessionHasErrors(['to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
    }

    public function test_halaman_menampilkan_tabel_ringkasan_dan_data_grafik(): void
    {
        $this->actingAs($this->admin())
            ->get(route('reports.occupancy', ['from' => '', 'to' => '']))
            ->assertOk()
            ->assertSee('Okupansi per Blok')
            ->assertSee('Ekspor CSV')
            ->assertSee('Blok A')
            ->assertViewHas('chart', fn ($c) => $c['labels'] === range('A', 'K')
                && array_sum($c['terisi']) === 6
                && array_sum($c['kosong']) === 52
                && array_sum($c['transaksi']) === 18);
    }

    public function test_ekspor_csv_berisi_tabel_lengkap(): void
    {
        $res = $this->actingAs($this->admin())
            ->get(route('reports.occupancy.export', ['from' => '', 'to' => '']))
            ->assertOk();

        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('okupansi-blok_awal_sekarang.csv', $res->headers->get('Content-Disposition'));

        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $baris = $this->urai($csv);
        $this->assertCount(13, $baris);   // judul kolom, 11 blok, dan total

        $this->assertSame([
            'Kode Blok', 'Nama Blok', 'Jumlah Slot', 'Slot Aktif', 'Slot Nonaktif', 'Terisi', 'Kosong',
            'Okupansi (%)', 'Transaksi Masuk (periode)', 'Rata-rata Lama Parkir (menit)',
        ], $baris[0]);
        $this->assertSame(['A', 'Blok A', '5', '5', '0', '4', '1', '80,0', '6', '193'], $baris[1]);
        $this->assertSame(['TOTAL', '', '58', '58', '0', '6', '52', '10,3', '18', '229'], $baris[12]);
    }

    public function test_ekspor_csv_menetralkan_teks_yang_menyerupai_rumus(): void
    {
        Block::where('code', 'A')->update(['name' => '=1+1']);

        $csv = $this->actingAs($this->admin())
            ->get(route('reports.occupancy.export', ['from' => '', 'to' => '']))
            ->streamedContent();

        $baris = $this->urai($csv);

        $this->assertSame("'=1+1", $baris[1][1]);   // diberi awalan agar Excel tidak menjalankannya
    }
}
