# Dokumentasi BeWild Outdoor

**Aplikasi Manajemen Reservasi Persewaan Alat Camping**
Web aplikasi full-stack (pelanggan, staff, admin) berbasis Laravel 13.

| | |
|---|---|
| Nama produk | BeWild Outdoor |
| Jenis layanan | Persewaan alat camping (tenda, alat tidur, alat masak, carrier, penerangan, perabot kemah). Sesuai tugas Kelas A, cakupannya hanya reservasi alat camping, tanpa glamping. |
| Kelas | A (fokus persewaan alat camping) |
| Anggota | Khoirul Bagus Wicaksono (K3524077), dikerjakan sendiri, lihat [bagian 3](#3-pembagian-kerja-jobdesk) |
| Repositori | https://github.com/EzBags/SewaAlatCamping |
| Branch dinilai | `main` |
| URL live | *diisi setelah deploy, lihat [bagian 11](#11-deployment)* |

---

## Daftar isi

1. [Ringkasan produk](#1-ringkasan-produk)
2. [Akun demo](#2-akun-demo)
3. [Pembagian kerja (jobdesk)](#3-pembagian-kerja-jobdesk)
4. [Kesesuaian fitur dengan kebutuhan](#4-kesesuaian-fitur-dengan-kebutuhan)
5. [Proses bisnis dan diagram alur](#5-proses-bisnis-dan-diagram-alur)
6. [Aturan bisnis](#6-aturan-bisnis)
7. [Desain database (ERD)](#7-desain-database-erd)
8. [Arsitektur dan teknologi](#8-arsitektur-dan-teknologi)
9. [Keamanan](#9-keamanan)
10. [UI/UX dan aksesibilitas](#10-uiux-dan-aksesibilitas)
11. [Deployment](#11-deployment)
12. [Instalasi lokal](#12-instalasi-lokal)
13. [Pengujian](#13-pengujian)
14. [Struktur repositori](#14-struktur-repositori)
15. [Batasan dan pengembangan lanjutan](#15-batasan-dan-pengembangan-lanjutan)

---

## 1. Ringkasan produk

BeWild Outdoor adalah persewaan alat camping fiktif dengan basecamp di Jl. Kaliurang, Yogyakarta. Aplikasi ini menangani seluruh siklus sewa:

1. Pengunjung melihat katalog, paket, cara sewa, artikel, dan kontak.
2. Pengunjung memesan alat/paket untuk rentang tanggal tertentu. **Stok divalidasi per hari** pada rentang tersebut.
3. Pembayaran lewat **gateway sandbox** (simulasi sukses/gagal), wajib dalam 60 menit.
4. Pelanggan membuka **Cek booking** (kode + email/HP) untuk mendapatkan **kartu pengambilan** berisi QR dummy dan checklist serah terima.
5. Pelanggan **tidak membayar deposit**. Saat mengambil alat, KTP asli dititipkan sebagai jaminan. Saat pengembalian staff **memeriksa kondisi**: bila semua baik dan tepat waktu KTP langsung dikembalikan; kerusakan/kehilangan/keterlambatan menjadi **tagihan wajib** dan KTP ditahan sampai lunas.
6. Pelanggan bisa **mengajukan pembatalan** dengan alasan; staff menyetujui (booking dibatalkan, stok dilepas, refund dicatat) atau menolak.
7. Staff/admin memantau ringkasan harian, transaksi, laporan grafik, dan mengelola katalog serta artikel. Admin juga mengelola akun dan melihat catatan tindakan staff.

## 2. Akun demo

| Peran | Email | Password | Halaman awal |
|---|---|---|---|
| Admin | `admin@demo.test` | `Admin#2026` | `/dashboard` (semua menu + Pengguna + Catatan tindakan) |
| Staff | `staff@demo.test` | `Staff#2026` | `/dashboard` (operasional, katalog, artikel) |
| User | `user@demo.test` | `User#2026` | `/akun` |

Data contoh yang ikut dibuat seeder (kode tetap, mudah untuk demo):

| Kode | Pemilik | Kondisi | Untuk mencoba |
|---|---|---|---|
| `BW-TENDA2` | user demo | Terkonfirmasi, ambil 7 hari lagi | Cek booking (kode + `user@demo.test`), kartu pengambilan, ajukan pembatalan |
| `BW-KEMAH4` | user demo | Sedang disewa, kembali besok | Staff: form pengembalian + cek kondisi |
| `BW-BATAL5` | user demo | Pembatalan **menunggu** | Staff: setujui/tolak pembatalan |
| `BW-RUSAK7` | user demo | Selesai, ada alat rusak & hilang | User: tagihan Rp450.000 (matras rusak + trekking pole hilang), KTP ditahan sampai lunas (bayar sandbox). Selama belum lunas, user demo **tidak bisa membuat reservasi baru** |
| 2 booking | tamu | Ambil **hari ini** | Staff: "Sewa hari ini", tombol Serahkan alat |
| `BW-TELAT3` | tamu | Sedang disewa, **telat 2 hari** | Staff: form pengembalian dengan denda keterlambatan |
| ±85 booking | tamu | Riwayat 12 bulan | Grafik laporan |

> Untuk mencoba reservasi baru sebagai user demo, lunasi dulu tagihan `BW-RUSAK7` di halaman akun, atau reservasi sebagai tamu dengan email lain.

## 3. Pembagian kerja (jobdesk)

Proyek dikerjakan **oleh satu orang, Khoirul Bagus Wicaksono (K3524077)**, sehingga seluruh peran dipegang anggota yang sama. Pembagian di bawah menunjukkan area tanggung jawab dan urutan pengerjaan.

| Anggota | Peran | Tanggung jawab |
|---|---|---|
| Khoirul Bagus Wicaksono (K3524077) | Project manager & analis | Analisis kebutuhan, perancangan proses bisnis, diagram alur, prioritas fitur |
| | Database engineer | Desain ERD, migrasi, seeder data demo dan riwayat transaksi |
| | Backend developer | Service stok & booking, controller, validasi, autentikasi, proteksi rute per peran, log tindakan |
| | Frontend / UI developer | Sistem desain (warna, tipografi), layout Blade + Tailwind, interaksi Alpine.js, grafik Chart.js, responsif & aksesibilitas |
| | QA / tester | 44 tes otomatis PHPUnit, uji manual lintas peran, uji responsif desktop & mobile |
| | DevOps & dokumentasi | Konfigurasi deploy Railway, CI GitHub Actions, README dan dokumen ini |

Linimasa pengerjaan:

| Tahap | Keluaran |
|---|---|
| 1. Analisis | Daftar fitur per peran, aturan stok/refund/jaminan KTP, diagram alur |
| 2. Database | 11 tabel, relasi, seeder akun demo + katalog + artikel + riwayat |
| 3. Backend | `StockService`, `BookingService`, 14 controller, middleware peran |
| 4. Frontend | 30+ view Blade, komponen (`x-field`, `x-status`, `x-ridges`), dashboard |
| 5. Pengujian | Tes fitur stok, siklus booking, akses peran, CRUD |
| 6. Rilis | Build aset, konfigurasi Railway, dokumentasi |

## 4. Kesesuaian fitur dengan kebutuhan

### Pengunjung / user

| Kebutuhan | Implementasi | Lokasi |
|---|---|---|
| Ringkasan alat, paket, cara reservasi, kontak | Beranda: daftar harga per kategori, 3 paket, 4 pos cara sewa, kontak | `/`, `/katalog` |
| Pilih alat/paket, tanggal, jumlah, data kontak; validasi stok per rentang tanggal | Form reservasi dengan sisa stok langsung (AJAX) + validasi ulang di server dengan kunci baris | `/reservasi`, `StockService` |
| Minimal 3 artikel | 4 artikel: memilih tenda, checklist 2H1M, memilih lokasi mendirikan tenda, merawat sleeping bag | `/artikel` |
| Cek booking (kode + email/HP), verifikasi confirmed, kartu pengambilan/QR/checklist | Kartu pengambilan berbentuk label alat, QR SVG, daftar alat, checklist serah terima | `/cek-booking` |
| Form alasan pembatalan, status pending/approved/rejected di profil | Form di detail booking akun; status tampil di riwayat dan bagian "Status pembatalan" | `/akun`, `/akun/booking/{kode}` |
| Grafik penyewaan per periode, pembatalan, pemakaian stok | Halaman Laporan (12 bulan/12 minggu) + tabel cadangan | `/dashboard/laporan` |
| Register/login email + password | Registrasi dengan validasi, login dengan rate limit | `/daftar`, `/masuk` |
| Riwayat sewa, status pembatalan, edit data pribadi | Halaman akun + edit profil + ganti password | `/akun`, `/akun/profil` |

> Catatan: grafik laporan ditempatkan di dashboard staff/admin karena berisi data seluruh pelanggan.

### Staff

| Kebutuhan | Implementasi | Lokasi |
|---|---|---|
| Sewa hari ini, pembatalan menunggu, pendapatan dummy, tabel transaksi | Ringkasan: pengambilan & pengembalian hari ini, pembatalan menunggu, pendapatan bulan ini, 10 transaksi terbaru | `/dashboard` |
| Terima/tolak pembatalan; jika diterima → cancelled, stok dilepas, catatan refund | Form keputusan dengan saran refund sesuai kebijakan dan catatan wajib | `/dashboard/pembatalan` |
| CRUD artikel | Tulis, edit, terbitkan/draf, hapus (Markdown) | `/dashboard/artikel` |
| CRUD alat, kategori, stok total, tarif harian | CRUD alat (tarif, biaya ganti, stok total, unit rusak, foto), kategori, paket | `/dashboard/alat`, `/dashboard/kategori`, `/dashboard/paket` |
| Kondisi alat rusak/hilang, user wajib ganti | Form pengembalian per alat, laporan kerusakan, tagihan penggantian, unit ditarik dari stok | `/dashboard/booking/{kode}`, `/dashboard/kondisi-alat` |

### Admin

| Kebutuhan | Implementasi | Lokasi |
|---|---|---|
| Semua fitur staff | Admin melewati middleware `role:staff,admin` | semua `/dashboard/*` |
| Manajemen akun admin, staff, user | CRUD akun, ubah peran, aktif/nonaktif, reset password; admin tidak bisa menurunkan/menghapus dirinya sendiri | `/dashboard/admin/pengguna` |
| Catatan tindakan staff | Log setiap aksi staff/admin (serah terima, pengembalian, keputusan pembatalan, CRUD) dengan filter per pelaku | `/dashboard/admin/catatan-tindakan` |

## 5. Proses bisnis dan diagram alur

### 5.1 Use case per peran

```mermaid
flowchart LR
    T([Tamu]) --> K[Lihat katalog, paket, artikel, kontak]
    T --> R[Buat reservasi]
    T --> P[Bayar sandbox]
    T --> C[Cek booking & kartu pengambilan]
    T --> D[Daftar / masuk]
    U([User]) --> R
    U --> H[Riwayat sewa & edit profil]
    U --> B[Ajukan pembatalan]
    U --> G[Bayar tagihan penggantian]
    S([Staff]) --> O[Ringkasan harian & transaksi]
    S --> ST[Serahkan alat]
    S --> KB[Terima pengembalian & cek kondisi]
    S --> PB[Setujui / tolak pembatalan]
    S --> CR[CRUD alat, kategori, paket, artikel]
    S --> L[Laporan grafik]
    A([Admin]) --> S2[Semua fitur staff]
    A --> AK[Kelola akun admin/staff/user]
    A --> LG[Catatan tindakan staff]
```

### 5.2 Alur reservasi dan pembayaran

```mermaid
flowchart TD
    A[Pilih tanggal ambil & kembali] --> B[Sistem hitung sisa stok per hari]
    B --> C[Pilih paket / alat + jumlah]
    C --> D[Isi data kontak + setujui syarat]
    D --> E{"Server: stok cukup tiap hari?<br/>Tagihan penggantian lunas?"}
    E -- Tidak --> C
    E -- Ya --> F[Booking dibuat: Menunggu pembayaran<br/>stok ditahan 60 menit]
    F --> G{Bayar sandbox dalam 60 menit?}
    G -- Gagal / tidak bayar --> H[Kedaluwarsa, stok dilepas]
    G -- Sukses --> I[Terkonfirmasi]
    I --> J[Cek booking: kode + email/HP]
    J --> K[Kartu pengambilan + QR + checklist]
```

### 5.3 Alur pengambilan, pengembalian, dan kondisi alat

```mermaid
flowchart TD
    K[Pelanggan datang dengan kartu pengambilan] --> L[Staff cocokkan kode, terima KTP asli<br/>sebagai jaminan, cek alat bersama]
    L --> M[Tandai diambil: Sedang disewa]
    M --> N[Pengembalian: staff cek kondisi per alat]
    N --> O{Ada rusak / hilang?}
    O -- Tidak --> P[Selesai, KTP langsung dikembalikan]
    O -- Ya --> Q[Catat kerusakan / denda telat<br/>opsional tarik unit dari stok]
    Q --> T[Selesai + tagihan wajib<br/>KTP ditahan, reservasi baru diblokir]
    T --> U["User bayar sandbox / staff tandai lunas"]
    U --> V[KTP dikembalikan]
```

### 5.4 Alur pembatalan

```mermaid
sequenceDiagram
    actor U as User
    participant W as Web BeWild
    actor S as Staff
    U->>W: Buka detail booking (belum diambil, sebelum tanggal ambil)
    U->>W: Kirim alasan pembatalan
    W-->>U: Status pembatalan: Menunggu
    W-->>S: Muncul di "Pembatalan menunggu" + badge menu
    S->>W: Lihat saran refund sesuai kebijakan
    alt Disetujui
        S->>W: Nominal refund + catatan refund
        W->>W: Booking = Dibatalkan, stok otomatis dilepas, pembayaran = Direfund
        W->>W: Catat log "cancellation.approved"
    else Ditolak
        S->>W: Catatan alasan penolakan
        W->>W: Booking tetap Terkonfirmasi, log "cancellation.rejected"
    end
    W-->>U: Status & catatan staff tampil di profil
```

### 5.5 Status booking

```mermaid
stateDiagram-v2
    [*] --> pending_payment: reservasi dibuat
    pending_payment --> confirmed: bayar sandbox sukses
    pending_payment --> expired: lewat 60 menit tanpa bayar
    pending_payment --> cancelled: pembatalan disetujui
    confirmed --> cancelled: pembatalan disetujui
    confirmed --> picked_up: staff serahkan alat
    confirmed --> no_show: tidak diambil sampai tanggal selesai
    picked_up --> returned: staff terima + cek kondisi
    returned --> [*]
    cancelled --> [*]
    expired --> [*]
    no_show --> [*]
```

Status yang **menahan stok**: `pending_payment` (≤60 menit), `confirmed`, `picked_up`. Status lain otomatis melepas stok tanpa perlu mengubah angka stok. Booking `picked_up` yang telat dikembalikan tetap menahan stok sampai hari ini, karena alatnya belum kembali ke basecamp.

## 6. Aturan bisnis

| Aturan | Nilai |
|---|---|
| Hitungan hari | Inklusif: ambil 1 Des, kembali 2 Des = 2 hari. Alat dianggap terpakai di semua hari tersebut. |
| Lama sewa | 1–14 hari, mulai paling cepat hari ini, maksimal 6 bulan ke depan |
| Stok tersedia | `stok total − unit rusak/hilang − puncak pemakaian harian` pada rentang tanggal |
| Paket | Memakai stok setiap alat penyusunnya (qty paket × qty komponen) |
| Biaya | `tarif harian × jumlah × hari`, dibayar online. Tanpa deposit uang. |
| Jaminan | KTP asli dititipkan saat ambil (staff wajib mencentang konfirmasi sebelum bisa menyerahkan alat). Dikembalikan saat pengembalian bila tanpa tagihan, atau setelah tagihan lunas. |
| Batas bayar | 60 menit sejak reservasi; lewat itu status `expired` |
| Pengambilan | Hanya booking terkonfirmasi, mulai tanggal ambil, tanpa pembatalan menunggu |
| Tidak diambil (no-show) | Staff bisa menandai sejak tanggal ambil; otomatis jika sampai tanggal selesai alat tidak diambil. Biaya sewa hangus, pengajuan batal yang menggantung ditutup. |
| Telat kembali | Alat tetap dihitung terpakai sampai hari ini, sehingga tidak bisa dipesan orang lain sebelum benar-benar kembali |
| Ubah stok alat | Stok total dikurangi unit rusak/hilang tidak boleh lebih kecil dari puncak pesanan aktif 6 bulan ke depan |
| Pembatalan menggantung | Jika booking yang diajukan batal keburu kedaluwarsa (belum dibayar), pengajuan otomatis ditutup tanpa refund |
| Pembatalan | Hanya untuk status menunggu bayar/terkonfirmasi, sebelum tanggal ambil lewat; satu pengajuan menunggu per booking |
| Saran refund | ≥3 hari sebelum ambil: 100% biaya sewa; 1–2 hari: 50%; hari H: Rp0; belum bayar: Rp0. Staff boleh mengubah nominal (maks. biaya sewa). |
| Kerusakan | Biaya default: hilang = biaya ganti penuh, rusak = 50% biaya ganti (bisa diubah staff) |
| Denda telat | Tarif sewa harian booking (sewa ÷ jumlah hari) × hari terlambat. Staff boleh mengubah atau membebaskan (isi 0). |
| Tagihan setelah kembali | Biaya kerusakan/kehilangan + denda telat menjadi tagihan wajib penuh; KTP ditahan sampai lunas |
| Wajib ganti | Selama tagihan penggantian belum lunas, akun/email tersebut tidak bisa membuat reservasi baru |
| Unit ditarik | Unit rusak/hilang bisa ditarik dari stok (`out_of_service`); dikembalikan lewat edit alat setelah diperbaiki |

Mengapa **puncak harian**, bukan jumlah total? Contoh stok tenda 4 unit: booking A memakai 3 unit tanggal 1–2, booking B memakai 3 unit tanggal 5–6. Keduanya sah karena tidak pernah lebih dari 3 unit dipakai di hari yang sama. Menjumlahkan total (6) akan salah menolak booking B.

## 7. Desain database (ERD)

```mermaid
erDiagram
    users ||--o{ bookings : "memesan"
    users ||--o{ cancellation_requests : "mengajukan"
    users ||--o{ articles : "menulis"
    users ||--o{ activity_logs : "melakukan"
    categories ||--o{ items : "berisi"
    packages ||--o{ item_package : "tersusun dari"
    items ||--o{ item_package : "menjadi isi"
    bookings ||--|{ booking_lines : "berisi"
    items ||--o{ booking_lines : "disewa satuan"
    packages ||--o{ booking_lines : "disewa paket"
    bookings ||--o{ cancellation_requests : "punya"
    bookings ||--o{ damage_reports : "punya"
    items ||--o{ damage_reports : "rusak/hilang"

    users {
        bigint id PK
        string name
        string email UK
        string phone
        string role "admin|staff|user"
        bool is_active
        string password "bcrypt"
    }
    categories {
        bigint id PK
        string name
        string slug UK
    }
    items {
        bigint id PK
        bigint category_id FK
        string name
        string photo_path
        int daily_rate
        int replacement_cost
        int total_stock
        int out_of_service
        bool is_active
    }
    packages {
        bigint id PK
        string name
        int daily_rate
        bool is_active
    }
    item_package {
        bigint package_id FK
        bigint item_id FK
        int qty
    }
    bookings {
        bigint id PK
        string code UK
        string access_token
        bigint user_id FK
        string contact_email
        date start_date
        date end_date
        string status
        string payment_status
        int subtotal
        int total
        int late_days
        int late_fee
        timestamp id_card_received_at
        timestamp id_card_returned_at
        int damage_total
        int replacement_due
        string replacement_status
    }
    booking_lines {
        bigint id PK
        bigint booking_id FK
        bigint item_id FK
        bigint package_id FK
        string name "snapshot"
        int qty
        int daily_rate
        int line_total
    }
    cancellation_requests {
        bigint id PK
        bigint booking_id FK
        text reason
        string status "pending|approved|rejected"
        int refund_amount
        text staff_note
        bigint handled_by FK
    }
    damage_reports {
        bigint id PK
        bigint booking_id FK
        bigint item_id FK
        string type "rusak|hilang"
        int qty
        int charge_amount
        bool removed_from_stock
    }
    articles {
        bigint id PK
        string title
        string slug UK
        text body "markdown"
        bool is_published
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        string action
        string description
        string ip_address
    }
```

Keputusan desain:

- **Uang** disimpan sebagai integer rupiah, bebas galat pembulatan desimal.
- **Stok tidak dikurangi secara fisik** saat booking. Sisa stok dihitung dari booking yang menahan stok, sehingga pembatalan/kedaluwarsa otomatis melepas stok tanpa risiko angka stok tidak sinkron.
- **`booking_lines.name` dan tarif adalah snapshot**, jadi riwayat transaksi tidak berubah walau harga alat diubah. Alat/paket yang punya riwayat transaksi tidak bisa dihapus (cukup dinonaktifkan).
- **Kunci baris** (`lockForUpdate`) pada alat diambil di awal transaksi pembuatan booking, sebelum pembacaan lain. Di MySQL (REPEATABLE READ) snapshot dibuat pada SELECT biasa pertama, jadi urutan ini memastikan pemesan kedua melihat booking yang baru disimpan pemesan pertama dan stok tidak jebol.
- Index pada `bookings(status)`, `bookings(start_date, end_date)`, email & HP untuk cek booking.

Tabel bawaan Laravel juga dipakai: `sessions`, `cache`, `jobs`, `password_reset_tokens`.

## 8. Arsitektur dan teknologi

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Framework | **Laravel 13** (PHP 8.3) | Routing, ORM Eloquent, validasi, autentikasi, migrasi, testing dalam satu paket |
| Database | **MySQL** (produksi), SQLite (lokal/tes) | MySQL umum di hosting; migrasi ditulis netral sehingga berjalan di keduanya |
| View | **Blade** + komponen anonim | Server-side rendering, cepat, SEO-friendly, sederhana |
| CSS | **Tailwind CSS 4** via Vite | Token desain di `@theme`, kelas utilitas konsisten |
| Interaksi | **Alpine.js** | Kalkulator reservasi, cek stok langsung, menu seluler, form pengembalian |
| Grafik | **Chart.js** (dimuat hanya di halaman laporan) | Ringan, bisa di-tree-shake |
| QR | **bacon/bacon-qr-code** (SVG) | Tanpa ekstensi Imagick, tajam di semua layar |
| Font | Archivo Variable (self-hosted via `@fontsource`) | Tanpa CDN eksternal, satu keluarga dengan sumbu lebar |
| Tes | PHPUnit (fitur) | 44 tes alur utama |
| CI | GitHub Actions | Build aset + tes otomatis setiap push |
| Deploy | Railway (Railpack) + MySQL | Deploy dari GitHub, healthcheck `/up` |

Pola kode:

- **Controller tipis, logika di service.** `StockService` (perhitungan stok) dan `BookingService` (siklus booking, pembatalan, pengembalian) bisa dites terpisah dan dipakai ulang oleh seeder.
- **Form Request** (`StoreBookingRequest`, `ItemRequest`) untuk validasi kompleks dengan pesan Bahasa Indonesia.
- **Middleware `EnsureRole`** (`role:staff,admin`) untuk proteksi rute dan pengecekan akun nonaktif.
- **`ActivityLogger`** mencatat setiap aksi staff/admin.
- Konstanta status di model (`Booking::CONFIRMED`, dll.) agar tidak ada string ajaib tersebar.

### Pemanfaatan AI

Pengembangan dibantu **Claude (Anthropic) melalui Claude Code** sebagai asisten pemrograman:

| Tahap | Peran AI | Kontrol manusia |
|---|---|---|
| Analisis | Merinci kebutuhan menjadi daftar fitur, aturan stok & refund | Memutuskan framework (Laravel), database (MySQL), nama brand |
| Kode | Membuat migrasi, service, controller, view, seeder | Meninjau alur, menjalankan aplikasi |
| Desain | Menyusun token warna/tipografi dan layout | Menilai hasil screenshot desktop & mobile |
| Pengujian | Menulis tes fitur dan menjalankan uji browser (Playwright) | Memverifikasi skenario demo |
| Dokumentasi | Menyusun dokumen ini dan diagram Mermaid | Melengkapi data anggota dan URL live |

Contoh bug yang ditemukan lewat tes dan diperbaiki: model `User` baru tidak membawa nilai default `is_active` sebelum di-refresh dari database, sehingga middleware menganggap akun nonaktif.

## 9. Keamanan

| Aspek | Penerapan |
|---|---|
| Hash password | bcrypt lewat cast `hashed` di model `User`; password minimal 8 karakter berisi huruf dan angka |
| Lupa password | Token reset bawaan Laravel (berlaku 60 menit, sekali pakai), pesan umum agar email tidak bisa ditebak, throttle 5/menit. Mode demo mengunci 3 akun demo dari reset. |
| Upload foto | Hanya JPG/PNG/WebP, maks. 2 MB, minimal 200×200 px; foto lama dihapus saat diganti |
| Validasi input | Semua form divalidasi di server (format tanggal, nomor HP Indonesia, email RFC, rentang angka, panjang teks); validasi di browser hanya bantuan |
| Proteksi rute | `auth` + `role:...`; pelanggan → 403 di dashboard, staff → 403 di menu admin; akun nonaktif dikeluarkan |
| Kepemilikan data | Detail booking/pembatalan di akun hanya untuk pemilik (user_id atau email sama), selain itu 404 |
| Akses tamu | Halaman bayar memakai token acak 40 karakter (`hash_equals`); kartu pengambilan butuh kode + email/HP |
| CSRF | Token CSRF di semua form (bawaan Laravel) |
| Brute force | Login 5 percobaan/menit per email+IP; throttle pada reservasi, bayar, cek booking, registrasi |
| XSS | Blade meng-escape output; artikel Markdown dirender dengan `html_input: strip` |
| Sesi | Regenerasi sesi saat login, invalidasi saat logout |
| Integritas stok | Transaksi DB + `lockForUpdate`; stok dihitung ulang di server walau browser menampilkan sisa stok |
| Audit | Catatan tindakan staff/admin dengan IP |

## 10. UI/UX dan aksesibilitas

**Konsep visual: "Pagi berkabut".** Suasana pendakian di pagi hari: langit terang, kabut di lembah, dan punggung gunung yang makin pucat di kejauhan. Hero beranda memakai foto tenda di atas lautan awan dengan lapisan kabut terang di bagian atas agar judul mudah dibaca, lalu "luruh" ke halaman lewat siluet punggung gunung berlapis (komponen `x-ridges`). Siluet yang sama dipakai di footer, pita "Cara sewa", dan sobekan kartu pengambilan. Warna gelap hanya untuk teks; tidak ada blok besar berwarna gelap.

| Token | Nilai | Pemakaian |
|---|---|---|
| Kabut | `#F5F8F4` | Latar halaman |
| Kabut dalam | `#E6EFE8` | Pita lembut, footer, sobekan kartu |
| Kertas | `#FFFFFF` | Panel, form |
| Pinus | `#1F3A32` | Teks utama (11,5:1 di atas latar) |
| Lumut | `#3B6B4C` | Tombol utama (teks putih 6,2:1), status aktif |
| Sage | `#A8C3AE` | Punggung bukit tengah, garis putus jalur |
| Biru kabut | `#DDE7EE` | Gunung terjauh |
| Matahari | `#F0B44C` | Aksen kecil dekoratif (logo, titik penanda) |
| Senja | `#2C5072` | Tautan dan cincin fokus keyboard (8,4:1) |

Tipografi: **Archivo** variabel, satu keluarga. Judul berbobot 650 dengan lebar 90% (lebih ringan dari versi awal), ukuran cair memakai `clamp()` dengan batas atas kurang dari 2,5x batas bawah agar zoom 200% tetap berfungsi. Paragraf memakai `text-wrap: pretty`, judul `text-wrap: balance`. Sudut membulat lembut (panel 16 px, tombol pil).

**Mode gelap "Malam di camp".** Mengikuti tema perangkat secara default; pengguna bisa mengganti lewat tombol bulan/matahari di header dan sidebar dashboard. Toggle dua keadaan sesuai pedoman: memilih kebalikan tema yang sedang tampil, dan bila sama dengan tema sistem pilihan dihapus sehingga situs kembali mengikuti sistem. Pilihan disimpan di `localStorage`, diterapkan oleh skrip inline kecil di `<head>` agar tidak ada kedipan tema salah, dan tersinkron antar tab.

| Token | Terang | Gelap |
|---|---|---|
| Latar | `#F5F8F4` | `#0F1A17` |
| Permukaan | `#FFFFFF` | `#1A2B25` |
| Teks utama | `#1F3A32` | `#E4EDE6` (14,9:1) |
| Teks redup | `#5A6E65` | `#9AAEA4` (7,6:1) |
| Tindakan utama | `#3B6B4C` + teks putih | `#8CC09A` + teks gelap (8,6:1) |
| Tautan & fokus | `#2C5072` | `#8FB8DE` |
| Galat | `#B23F14` | `#FF9C7A` |

Cara kerja: setiap token warna memakai `light-dark()`, jadi seluruh komponen ikut berganti tanpa kelas khusus. Untuk browser lama, Lightning CSS (bawaan Tailwind 4) menambahkan polyfill otomatis, ditambah blok `@supports not` berbasis `prefers-color-scheme`. Hal khusus: QR kartu pengambilan selalu putih agar terbaca scanner, hasil cetak selalu terang, foto sedikit diredupkan dan ilustrasi alat dibalik warnanya saat gelap, grafik laporan membaca warna dari token dan digambar ulang saat tema berganti. Audit otomatis axe-core (kontras, label, nama tombol, alt gambar) lolos di 14 halaman utama pada kedua tema.

**Status sebagai penanda jalur.** Status tidak memakai "pill" berwarna, melainkan penanda cat seperti di jalur pendakian, dan bentuknya ikut membedakan arti (tidak hanya warna): batang penuh = beres (terkonfirmasi, lunas), batang ganda = sedang berjalan (sedang disewa), batang garis tepi = menunggu tindakan, batang terputus = berhenti/bermasalah (dibatalkan, ditolak, rusak, hilang), titik = selesai/tidak aktif.

**Tampilan HP.** Sebagian besar pelanggan memesan lewat HP, jadi setiap tabel (riwayat sewa, transaksi, alat, pengguna, dll.) otomatis berubah menjadi kartu bertumpuk berlabel saat ruangnya sempit, memakai *container query* (pedoman `responsive-table`). Audit otomatis di lebar 360 px dan 390 px, mode terang dan gelap, memastikan tidak ada elemen yang keluar dari panel di 36 halaman.

**Foto.** Semua foto diambil dari Unsplash (Unsplash License: bebas dipakai, termasuk komersial, tanpa wajib atribusi), diunduh dari CDN resmi `images.unsplash.com` dalam format WebP dan disimpan di `public/images/foto`. Foto hero dimuat dengan `fetchpriority="high"`; foto lain di bawah layar memakai `loading="lazy"`.

| Berkas | ID foto Unsplash | Dipakai di |
|---|---|---|
| `hero-1280.webp`, `hero-2000.webp` | `photo-1476041800959-2f6bb412c8ce` | Hero beranda |
| `kabut-tenda.webp` | `photo-1533873984035-25970ab07461` | Cara sewa, katalog |
| `tenda.webp` | `photo-1471115853179-bb1d604434e0` | Kategori Tenda |
| `tidur.webp` | `photo-1532339142463-fd0a8979791a` | Kategori Perlengkapan Tidur |
| `masak.webp` | `photo-1525811902-f2342640856e` | Kategori Peralatan Masak |
| `carrier.webp` | `photo-1501555088652-021faa106b9b` | Kategori Carrier & Ransel, halaman masuk |
| `navigasi.webp` | `photo-1484910292437-025e5d13ce87` | Kategori Penerangan & Navigasi |
| `perabot.webp` | `photo-1537225228614-56cc3556d7ed` | Kategori Perabot Kemah |
| `tips-tenda.webp` | `photo-1510312305653-8ed496efae75` | Sampul artikel tenda |
| `checklist.webp` | `photo-1504609773096-104ff2c73ba4` | Sampul artikel checklist |
| `lokasi.webp` | `photo-1464822759023-fed622ff2c3b` | Sampul artikel lokasi, halaman daftar |
| `sleepingbag.webp` | `photo-1504280390367-361c6d9f38f4` | Sampul artikel sleeping bag |
| `basecamp.webp` | `photo-1499696010180-025ef6e1a8f9` | Bagian kontak |

Staff tetap bisa mengunggah foto sendiri untuk alat dan sampul artikel lewat dashboard.

**Pedoman web modern.** Pengerjaan UI mengikuti skill `modern-web-guidance` di `.agents/skills/` (pedoman `optimize-image-priority`, `dialog`, `prevent-page-scroll-under-modal-dialog`, `typography`, `visual-effects`, `dark-mode`, `dark-mode-toggle`, `color`, dan `responsive-table`): prioritas gambar LCP, `<dialog>` native dengan fokus awal di aksi aman, pencegahan gulir halaman di balik dialog, tipografi cair, dan gradien di ruang warna OKLab dengan fallback.

Aksesibilitas dasar:

- Kontras teks ≥ 4,5:1 (teks utama 11,5:1, teks redup 5,1:1, teks putih di tombol 6,2:1).
- Fokus keyboard terlihat (garis biru senja 3 px), tautan "Lewati ke konten".
- Label terhubung ke setiap input, pesan galat lewat `aria-describedby` dan `aria-invalid`.
- Status selalu berupa teks + warna (tidak hanya warna).
- Grafik punya `aria-label` dan tabel data cadangan.
- Target sentuh minimal 44 px; `prefers-reduced-motion` dihormati.
- Responsif dari 360 px sampai desktop; tabel lebar bisa digeser horizontal di dalam panel.

Fitur bantu pengguna:

- **Bar total di HP**: di form reservasi, total biaya dan tombol ke ringkasan selalu terlihat di bawah layar.
- **Hitung mundur pembayaran**: sisa waktu 60 menit tampil di halaman bayar; tombol bayar mati saat waktu habis.
- **Salin kode & cetak kartu**: kode booking bisa disalin sekali klik; kartu pengambilan bisa dicetak atau disimpan sebagai PDF (navigasi otomatis disembunyikan saat cetak).
- **Checklist serah terima tersimpan** di browser pelanggan, tidak hilang saat halaman dimuat ulang.
- **Foto alat**: staff bisa mengunggah foto; tanpa foto, tampil ilustrasi bawaan per kategori sehingga katalog tidak kosong.
- **Dialog konfirmasi** bergaya aplikasi (bukan `confirm()` bawaan browser) untuk aksi penting; aksi menghapus memberi fokus awal ke "Batal".
- **Lupa password** dengan link reset.
- **Buka booking cepat (staff)**: kolom di Ringkasan menerima kode yang diketik (dengan/tanpa `BW-`) atau hasil scan QR kartu (`BEWILD|BW-…|…`).

## 11. Deployment

### Opsi utama: Railway (gratis/trial, deploy dari GitHub)

1. Buat akun di railway.com, pilih **New Project → Deploy from GitHub repo** → pilih repositori ini.
2. Di project yang sama, tambahkan **Database → MySQL**.
3. Di service aplikasi, buka **Variables** dan isi:

   ```
   APP_NAME="BeWild Outdoor"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:...            # hasil: php artisan key:generate --show
   APP_URL=https://<domain-railway-anda>
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_URL=${{MySQL.MYSQL_URL}}
   SESSION_DRIVER=database
   CACHE_STORE=database
   LOG_CHANNEL=stderr
   APP_DEMO=true                 # tampilkan akun demo & link reset di layar; false untuk produksi sungguhan
   MAIL_MAILER=log               # ganti ke smtp + MAIL_* jika ingin email reset terkirim
   ```

4. `railway.json` sudah mengatur build (Railpack mendeteksi Laravel, menjalankan `composer install` dan `npm run build`), pre-deploy `php artisan bewild:setup` (migrasi + data demo bila database kosong), dan healthcheck `/up`.
5. Foto alat disimpan di `storage/app/public`. Filesystem Railway tidak permanen, jadi tambahkan **Volume** yang di-mount ke `/app/storage/app/public` agar foto tidak hilang saat deploy ulang. `bewild:setup` otomatis membuat symlink `public/storage`.
6. Buka **Settings → Networking → Generate Domain**. URL tersebut adalah URL live untuk dikumpulkan.

### Opsi lain: shared hosting / cPanel

1. Jalankan `composer install --no-dev --optimize-autoloader` dan `npm ci && npm run build` di komputer sendiri.
2. Unggah seluruh folder; arahkan document root domain ke folder `public/`.
3. Buat database MySQL di cPanel, isi `.env` (salin dari `.env.example`, `APP_ENV=production`, `APP_DEBUG=false`).
4. Jalankan `php artisan key:generate` lalu `php artisan bewild:setup` (lewat Terminal cPanel atau SSH).
5. Opsional: cron `* * * * * php /path/artisan schedule:run` untuk merapikan booking kedaluwarsa (tanpa cron pun stok tetap dilepas otomatis saat halaman dibuka).

## 12. Instalasi lokal

Prasyarat: PHP 8.3+, Composer, Node.js 22+, MySQL 8 (atau SQLite untuk coba cepat).

```bash
git clone <url-repo> bewild && cd bewild
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# MySQL: buat database "bewild" lalu sesuaikan DB_* di .env
# SQLite: set DB_CONNECTION=sqlite, hapus baris DB_HOST..DB_PASSWORD, lalu: touch database/database.sqlite
php artisan bewild:setup
php artisan serve
```

Buka `http://localhost:8000`. Untuk mengulang data demo dari awal: `php artisan migrate:fresh --seed`.

## 13. Pengujian

```bash
php artisan test
```

Hasil terakhir: **44 tes, 276 assertion, semua lulus.**

| Berkas | Yang diuji |
|---|---|
| `StockAvailabilityTest` | Booking dalam stok; tolak melebihi stok; tanggal bertumpuk vs tidak; paket memakai stok komponen; unit rusak tidak bisa disewa; booking kedaluwarsa melepas stok; validasi input (tanggal lalu, HP, email, persetujuan, maks 14 hari, pilihan kosong) |
| `BookingLifecycleTest` | Bayar sandbox; token salah ditolak; cek booking hanya dengan kontak cocok (format HP +62 diterima) dan menampilkan QR + checklist; pembatalan disetujui → cancelled + stok lepas + refund + log; pembatalan ditolak; user lain tidak bisa membatalkan; serah terima ditolak tanpa konfirmasi KTP; pengembalian dengan kehilangan → tagihan penuh + KTP ditahan + unit ditarik + blokir reservasi baru sampai lunas, lalu lunas = KTP dikembalikan; serah terima sebelum tanggal ditolak; snapshot baris paket |
| `AuthAndAccessTest` | Buka booking dari kode/scan QR (staff saja); login 3 akun demo; password salah; registrasi meng-hash password dan menautkan booking tamu; tamu dialihkan ke login; user 403 di dashboard; staff 403 di menu admin; admin membuat akun + log; admin tidak bisa menurunkan diri; akun nonaktif dikeluarkan |
| `AuditFollowUpTest` | Upload, ganti, dan hapus foto alat; tolak berkas bukan gambar/terlalu kecil; denda telat 2 hari menjadi tagihan penuh (KTP ditahan) dan bisa dibebaskan; alur lupa password (link, token salah ditolak, password berganti); mode demo menampilkan link dan mengunci akun demo |
| `StockEdgeCaseTest` | Sewa telat kembali tetap menahan stok; booking tidak diambil menjadi no-show otomatis (pembatalan menggantung ditutup); staff menandai no-show hanya sejak tanggal ambil; stok tidak bisa diturunkan di bawah pesanan aktif; pengajuan batal ditutup saat booking kedaluwarsa |
| `CatalogManagementTest` | Semua halaman publik 200; CRUD alat + validasi unit rusak ≤ stok; alat dalam paket tidak bisa dihapus; CRUD kategori + cegah duplikat & hapus kategori berisi; CRUD paket; CRUD artikel + HTML mentah dibuang |

Uji manual tambahan: alur reservasi → bayar gagal → bayar sukses → kartu pengambilan di browser (Playwright), serta screenshot semua halaman dashboard di lebar 1366 px dan 390 px tanpa scroll horizontal.

## 14. Struktur repositori

```
app/
  Http/Controllers/        HomeController, CatalogController, ReservationController, PaymentController,
                           BookingCheckController, ArticleController
    Auth/                  AuthController (login, daftar, keluar)
    Account/               AccountController (riwayat, pembatalan, penggantian, profil)
    Dashboard/             Dashboard, Booking, Cancellation, DamageReport, Item, Category, Package, Article, Report
    Admin/                 UserController, ActivityLogController
  Http/Middleware/         EnsureRole (proteksi per peran)
  Http/Requests/           StoreBookingRequest, ItemRequest
  Models/                  User, Category, Item, Package, Booking, BookingLine, CancellationRequest,
                           DamageReport, Article, ActivityLog
  Services/                StockService, BookingService, ActivityLogger
  Support/helpers.php      rupiah(), tanggal()
database/migrations/       users, katalog, booking, konten & log
database/seeders/          DatabaseSeeder (akun demo), CatalogSeeder, ArticleSeeder, BookingSeeder
resources/css/app.css      Token desain + komponen
resources/js/              app.js (Alpine: reservasi, pengembalian), charts.js (laporan)
resources/views/
  components/              layout.public, layout.dashboard, field, status, flash, logo, contours
  public/                  beranda, katalog, reservasi, pembayaran, cek booking, artikel
  account/ auth/           halaman pelanggan
  dashboard/ admin/        halaman staff & admin
  errors/                  403, 404, 419, 429, 500
routes/web.php             Semua rute, dikelompokkan per peran
routes/console.php         bewild:setup, bewild:expire-bookings
tests/Feature/             44 tes fitur
docs/DOKUMENTASI.md        Dokumen ini
railway.json               Konfigurasi deploy
```

## 15. Batasan dan pengembangan lanjutan

- Pembayaran dan refund hanya simulasi sandbox; integrasi nyata (Midtrans/Xendit) bisa menggantikan `PaymentController::pay` dengan callback webhook.
- Email belum dikirim sungguhan (`MAIL_MAILER=log`). Kode booking tampil di layar, bisa disalin/dicetak, dan tersimpan di akun. Dalam mode demo, link reset password ditampilkan di layar.
- Halaman bayar tamu memakai token acak di URL (`?token=`), sehingga bisa tercatat di riwayat browser. Cukup untuk sandbox; untuk produksi sebaiknya diganti sesi bertanda tangan.
- QR berisi kode booking + potongan hash token (dummy); staff mencocokkan kode di dashboard.
- Perubahan isi paket memengaruhi perhitungan stok booking aktif yang memakai paket tersebut (diberi peringatan di form).
