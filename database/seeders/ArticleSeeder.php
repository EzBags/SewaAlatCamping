<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('email', 'staff@demo.test')->first();

        $articles = [
            [
                'Tips memilih tenda untuk pemula',
                'Kapasitas, lapisan, dan berat: tiga hal yang menentukan apakah malam pertamamu di gunung nyenyak atau basah.',
                40,
                <<<'MD'
Tenda adalah rumahmu selama di alam. Salah pilih, kamu bisa kedinginan, kebasahan, atau memanggul beban yang tidak perlu. Untuk pemula, ada tiga hal yang paling menentukan.

## 1. Kapasitas: tambah satu dari jumlah orang

Label "2 orang" artinya dua badan berbaring rapat tanpa ruang untuk tas. Kalau kamu berdua dan membawa carrier, pilih tenda **2 orang dengan teras** atau langsung **tenda 4 orang** jika perjalanannya tidak jauh dari parkiran.

## 2. Single layer atau double layer

- **Double layer** punya dinding dalam dan flysheet terpisah. Embun menempel di flysheet, bukan di sleeping bag. Ini pilihan paling aman untuk gunung di Indonesia yang lembap.
- **Single layer** lebih ringan dan cepat didirikan, tapi mudah berembun. Cocok untuk pantai atau bumi perkemahan saat kemarau.

Lihat juga angka **waterproof** (biasanya 1500–3000 mm). Untuk musim hujan, pilih minimal 2000 mm.

## 3. Berat dan frame

Frame fiberglass lebih murah dan cukup kuat untuk kemah biasa. Frame aluminium lebih ringan dan tidak mudah patah saat angin kencang. Kalau kamu mendaki lebih dari 6 jam, setiap 500 gram terasa.

## Sebelum berangkat

1. Dirikan tenda sekali di rumah atau di basecamp saat pengambilan. Staff kami akan menunjukkan caranya.
2. Hitung pasak dan tali. Pasak yang kurang membuat tenda goyah saat angin malam.
3. Bawa trash bag besar untuk membungkus tenda basah saat pulang.

Masih ragu? Mulai dari **Tenda Dome 2 Orang** di katalog: double layer, berdiri sendiri, dan cukup untuk dua orang dengan teras untuk tas.
MD,
            ],
            [
                'Checklist alat camping untuk pendakian 2 hari 1 malam',
                'Daftar periksa yang kami pakai sendiri di basecamp, dibagi per fungsi supaya tidak ada yang tertinggal.',
                25,
                <<<'MD'
Lupa satu barang kecil bisa merusak satu perjalanan. Kami menyusun checklist ini dari pertanyaan yang paling sering muncul di basecamp. Cetak, centang, lalu berangkat.

## Tidur

- [ ] Tenda (cek frame, pasak, tali, dan flysheet)
- [ ] Sleeping bag sesuai suhu tujuan
- [ ] Matras
- [ ] Pakaian tidur kering, simpan dalam plastik

## Masak dan minum

- [ ] Kompor portable dan gas kaleng
- [ ] Nesting atau panci kecil
- [ ] Korek api + cadangan
- [ ] Botol minum minimal 2 liter per orang
- [ ] Logistik: makanan berat, camilan, kopi atau teh

## Pakaian

- [ ] Jaket tahan angin
- [ ] Jas hujan atau ponco
- [ ] Kaos kaki cadangan
- [ ] Sarung tangan dan kupluk untuk di atas 2.500 mdpl

## Penerangan dan keselamatan

- [ ] Headlamp + baterai cadangan
- [ ] P3K pribadi dan obat rutin
- [ ] Peluit
- [ ] Power bank

## Lain-lain

- [ ] Trash bag untuk membawa turun sampah
- [ ] Tisu basah
- [ ] Fotokopi KTP untuk registrasi jalur

**Tips:** saat mengambil alat di basecamp BeWild, kartu pengambilan sudah berisi daftar alat sewaanmu. Cocokkan satu per satu dengan staff sebelum berangkat, supaya kondisi alat tercatat jelas.
MD,
            ],
            [
                'Memilih lokasi mendirikan tenda yang aman',
                'Tenda sebagus apa pun tetap bisa kebanjiran atau roboh kalau salah tempat. Lima hal yang perlu dicek sebelum memasang pasak pertama.',
                12,
                <<<'MD'
Banyak masalah di malam pertama camping bukan karena alatnya, tapi karena lokasi tenda. Sebelum membuka tas tenda, luangkan lima menit untuk memeriksa sekeliling.

## 1. Cari tanah yang rata dan sedikit lebih tinggi

Tanah miring membuat badan merosot sepanjang malam. Tanah cekung menjadi tempat air berkumpul saat hujan. Pilih permukaan rata yang sedikit lebih tinggi dari sekitarnya, lalu singkirkan batu dan ranting tajam yang bisa melubangi lantai tenda.

## 2. Jauhi jalur air dan tepi sungai

Bekas aliran air terlihat dari tanah yang berpasir, kerikil yang tersusun, atau rumput yang rebah searah. Jangan mendirikan tenda di situ. Beri jarak minimal 20 meter dari sungai, karena debit air bisa naik cepat saat hujan di hulu.

## 3. Perhatikan pohon di atasmu

Pohon memberi teduh, tapi dahan mati bisa jatuh saat angin kencang. Lihat ke atas sebelum memasang tenda. Hindari juga pohon tinggi yang berdiri sendiri saat musim petir.

## 4. Atur arah pintu tenda

Arahkan pintu membelakangi arah angin dominan agar angin dingin tidak langsung masuk. Di gunung, angin biasanya bertiup dari lembah ke puncak pada siang hari dan sebaliknya pada malam hari.

## 5. Ikuti aturan area camp

- Dirikan tenda hanya di area yang diizinkan pengelola jalur atau bumi perkemahan.
- Jaga jarak dari tenda kelompok lain dan dari area masak.
- Bawa turun semua sampah, termasuk sisa makanan.

## Saat tenda sudah berdiri

1. Pasang semua pasak dengan sudut sekitar 45 derajat, miring menjauhi tenda.
2. Kencangkan tali flysheet agar tidak menempel ke dinding dalam.
3. Gali parit kecil hanya jika diizinkan, dan timbun kembali sebelum pulang.

Butuh tenda yang cepat berdiri? **Tenda Dome 2 Orang** di katalog kami bisa didirikan dalam sekitar 10 menit dan sudah termasuk pasak serta tali.
MD,
            ],
            [
                'Merawat sleeping bag supaya tetap hangat',
                'Sleeping bag yang lembap kehilangan separuh kehangatannya. Lima kebiasaan sederhana untuk menjaganya selama di gunung.',
                5,
                <<<'MD'
Sleeping bag bekerja dengan menjebak udara hangat di antara serat isiannya. Saat isian itu basah atau tertekan, kehangatannya turun drastis. Berikut kebiasaan yang membuat sleeping bag sewaan tetap nyaman dan aman dari biaya penggantian.

1. **Simpan dalam kantong kedap air** selama perjalanan. Hujan di jalur adalah penyebab paling umum sleeping bag basah.
2. **Keluarkan dan kibaskan** begitu tenda berdiri, supaya isiannya mengembang sebelum dipakai.
3. **Jangan tidur dengan pakaian basah.** Ganti dulu dengan pakaian kering agar keringat tidak terserap ke isian.
4. **Jauhkan dari kompor dan api unggun.** Bahan nilon meleleh dengan cepat dan lubang kecil sudah termasuk kerusakan.
5. **Jemur sebentar sebelum dikemas pulang** jika ada sinar matahari pagi.

## Kalau terjadi kerusakan

Kami memeriksa kondisi setiap alat saat dikembalikan bersamamu. Biaya perbaikan atau penggantian alat yang rusak akan muncul sebagai tagihan di halaman akunmu, dan KTP yang kamu titipkan sebagai jaminan dikembalikan setelah tagihan lunas. Laporkan kerusakan sejak awal, karena kejujuran selalu kami hargai dalam penentuan biaya.
MD,
            ],
        ];

        $covers = [
            'Tips memilih tenda untuk pemula' => 'images/foto/tips-tenda.webp',
            'Checklist alat camping untuk pendakian 2 hari 1 malam' => 'images/foto/checklist.webp',
            'Memilih lokasi mendirikan tenda yang aman' => 'images/foto/lokasi.webp',
            'Merawat sleeping bag supaya tetap hangat' => 'images/foto/sleepingbag.webp',
        ];

        foreach ($articles as [$title, $excerpt, $daysAgo, $body]) {
            Article::create([
                'title' => $title,
                'slug' => Str::slug($title),
                'excerpt' => $excerpt,
                'cover_path' => $covers[$title] ?? null,
                'body' => $body,
                'reading_minutes' => Article::estimateReadingMinutes($body),
                'author_id' => $author?->id,
                'is_published' => true,
                'published_at' => now()->subDays($daysAgo),
            ]);
        }
    }
}
