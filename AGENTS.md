# Panduan untuk agen/kontributor

- Stack: Laravel 13 (PHP 8.3), Blade + Tailwind 4 + Alpine.js, Vite. Bahasa antarmuka: Indonesia.
- Logika bisnis ada di `app/Services` (`StockService`, `BookingService`); controller tetap tipis.
- Aksi staff/admin yang mengubah data wajib dicatat lewat `ActivityLogger::log()`.
- Uang disimpan sebagai integer rupiah; tampilkan dengan helper `rupiah()`. Tanggal tampil dengan `tanggal()`.
- Token desain ada di `resources/css/app.css` (`@theme`); jangan menambah warna di luar token.
- Jangan campur `@php(...)` inline dengan blok `@php ... @endphp` dalam satu view.
- Sebelum commit: `vendor/bin/pint`, `npm run build`, `php artisan test`.
- Untuk pekerjaan HTML/CSS/JS sisi klien, konsultasikan dulu skill `.agents/skills/modern-web-guidance` (search, retrieve, lalu terapkan).
- Desain "Pagi berkabut": latar terang, warna gelap hanya untuk teks, foto di `public/images/foto` (sumber di docs bagian 10).
