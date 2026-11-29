<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: blok dan denah harus ada sebelum slot
        $this->call([
            UserSeeder::class,
            BlockSeeder::class,
            MapCellSeeder::class,
            SlotSeeder::class,
            DemoTransactionSeeder::class // done yah demotransaction
            // Kalau nanti ingin database benar-benar kosong untuk demo, beri tanda // pada baris itu lalu jalankan migrate:fresh --seed
        ]);
    }
}
