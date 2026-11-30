# SIMASI-PARKIR Web

Sistem Informasi Manajemen dan Navigasi Parkir Terpadu Fasilkom Universitas Jember, berbasis Laravel.
Proyek akhir mata kuliah Pemrograman Berbasis Website, Program Studi Informatika, Fakultas Ilmu Komputer, Universitas Jember.

## Masalah yang diselesaikan

- Pengendara sulit mengetahui slot parkir yang masih kosong.
- Mahasiswa sulit menemukan kembali posisi motornya di area parkir yang padat.
- Pengelolaan manual tidak meninggalkan catatan yang terstruktur dan permanen.

## Fitur

- Pencarian lokasi motor lewat nomor plat (publik, dibatasi, tanpa data pribadi) lengkap dengan rute dari gerbang.
- Peta parkir yang diperbarui otomatis setiap 15 detik.
- Pencatatan kendaraan masuk (rekomendasi slot terdekat dan rute memakai algoritma BFS) dan keluar.
- Daftar kendaraan terparkir, data kendaraan, serta laporan riwayat parkir (dapat dicetak).
- Laporan okupansi per blok dengan grafik dan ekspor CSV (khusus admin).
- Manajemen pengguna, blok, dan slot (khusus admin).
- Pembatasan akses berdasarkan peran: tamu, petugas, admin.

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | admin@simasi-parkir.test | password |
| Petugas | petugas1@simasi-parkir.test | password |
| Petugas | petugas2@simasi-parkir.test | password |

Data demo: 58 slot, 18 transaksi parkir (6 masih aktif). Untuk basis data kosong, beri tanda komentar pada
`DemoTransactionSeeder::class` di `database/seeders/DatabaseSeeder.php`.
Mengembalikan data ke kondisi awal: `php artisan migrate:fresh --seed`.

## Struktur penting

| Lokasi | Isi |
|---|---|
| `routes/web.php`, `routes/modules/` | Route, dipisah per modul |
| `app/Http/Controllers`, `app/Http/Requests` | Controller dan validasi |
| `app/Http/Middleware/EnsureRole.php` | Middleware `role` |
| `app/Services/RouteFinder.php` | BFS: jarak, rute, instruksi |
| `app/Services/OccupancyReport.php` | Perhitungan okupansi |
| `app/Models` | Model dan relasi Eloquent |
| `database/migrations`, `database/seeders` | Skema dan data awal |
| `resources/views` | Blade: layout, halaman, komponen |
| `public/js`, `public/css` | jQuery, komponen peta, gaya |
| `tests` | Pengujian otomatis |
