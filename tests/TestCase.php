<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman: test tidak boleh menyentuh database selain SQLite di memori.
     * Dijalankan sebelum RefreshDatabase sempat menghapus tabel.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $koneksi  = config('database.default');
        $database = config("database.connections.{$koneksi}.database");

        if ($koneksi !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Test dihentikan demi keamanan data. Database aktif: {$koneksi} ({$database}), "
                . 'seharusnya sqlite (:memory:). Periksa config cache dan variabel lingkungan.'
            );
        }
    }
}
