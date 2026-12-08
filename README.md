# BeWild Outdoor

Aplikasi manajemen reservasi persewaan alat camping: katalog dan paket, reservasi dengan validasi stok per tanggal, pembayaran sandbox, kartu pengambilan ber-QR, pembatalan dengan persetujuan staff, pemeriksaan kondisi alat (rusak/hilang wajib ganti), laporan grafik, serta manajemen akun dan catatan tindakan untuk admin.

Dibangun dengan **Laravel 13**, Blade, Tailwind CSS 4, Alpine.js, Chart.js, dan MySQL.

Dikerjakan oleh **Khoirul Bagus Wicaksono (K3524077)**, Kelas A. Branch yang dinilai: `main`.

**Dokumentasi lengkap** (proses bisnis, diagram, ERD, jobdesk, deployment): [`docs/DOKUMENTASI.md`](docs/DOKUMENTASI.md) · versi PDF: [`docs/DOKUMENTASI.pdf`](docs/DOKUMENTASI.pdf)

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@demo.test | Admin#2026 |
| Staff | staff@demo.test | Staff#2026 |
| User | user@demo.test | User#2026 |

Kode booking contoh: `BW-TENDA2` (cek booking dengan email `user@demo.test`), `BW-KEMAH4`, `BW-BATAL5`, `BW-RUSAK7`.

## Menjalankan secara lokal

Prasyarat: PHP 8.3+, Composer, Node.js 22+, MySQL 8 (atau SQLite).

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan bewild:setup   # migrasi + data demo
php artisan serve
```

Untuk SQLite: set `DB_CONNECTION=sqlite` di `.env`, hapus baris `DB_HOST` sampai `DB_PASSWORD`, lalu `touch database/database.sqlite` sebelum `bewild:setup`.

## Tes

```bash
php artisan test
```

44 tes fitur mencakup validasi stok per rentang tanggal, siklus booking (bayar, cek booking, pembatalan, serah terima, pengembalian dengan kerusakan), proteksi rute per peran, dan CRUD katalog/artikel.

## Deploy

Konfigurasi Railway ada di `railway.json` (build Railpack, pre-deploy `php artisan bewild:setup`, healthcheck `/up`). Langkah lengkap, termasuk alternatif shared hosting, ada di bagian 11 dokumentasi.
