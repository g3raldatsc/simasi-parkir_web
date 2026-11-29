<?php

namespace Tests\Unit;

use App\Models\ParkingTransaction;
use PHPUnit\Framework\TestCase;

class DurationTest extends TestCase
{
    public function test_format_durasi_dalam_bahasa_indonesia(): void
    {
        $kasus = [
            0   => '0 menit',
            45  => '45 menit',
            60  => '1 jam',
            61  => '1 jam 1 menit',
            229 => '3 jam 49 menit',
            -5  => '0 menit',
        ];

        foreach ($kasus as $menit => $diharapkan) {
            $this->assertSame($diharapkan, ParkingTransaction::formatDuration($menit), "Masukan: {$menit} menit");
        }
    }
}
