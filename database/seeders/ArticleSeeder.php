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
                'Glamping minimalis: nyaman tanpa ribet',
                'Kemah santai tidak harus membawa satu mobil penuh. Begini cara menata glamping berdua dengan barang secukupnya.',
                12,
                <<<'MD'
Glamping atau *glamorous camping* sering dibayangkan mahal: tenda besar, kasur, lampu gantung di mana-mana. Padahal kenyamanan datang dari beberapa barang yang tepat, bukan dari banyaknya barang.

## Mulai dari tempat tidur

Tidur nyenyak adalah 80% dari kesan glamping. Ganti matras spons dengan **matras angin** setebal 5 cm, lalu bawa selimut dari rumah alih-alih sleeping bag. Tenda 4 orang untuk berdua memberi ruang untuk duduk tegak dan menaruh tas di dalam.

## Satu area duduk yang rapi

Satu **meja lipat** dan dua **kursi lipat** sudah membuat area makan terasa seperti teras rumah. Pasang flysheet di atasnya kalau cuaca tidak menentu.

## Cahaya hangat, bukan terang

Satu **lampu tenda LED** di dalam dan satu di area duduk sudah cukup. Hindari lampu putih terlalu terang yang menarik serangga.

## Pilih lokasi yang mendukung

Bumi perkemahan dengan toilet dan air bersih membuat glamping tetap santai. Beberapa lokasi favorit pelanggan kami: Ranca Upas, Kalibiru, dan tepi Danau Toba.

## Yang tidak perlu dibawa

- Peralatan masak lengkap, jika lokasi menyediakan warung
- Banyak dekorasi. Satu kain motif dan satu lampu sudah cukup untuk foto
- Pakaian berlebihan. Dua set cukup untuk satu malam

**Paket Glamping Minimalis** di katalog kami berisi persis daftar di atas, plus hammock untuk sore hari.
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

Kami memeriksa kondisi setiap alat saat dikembalikan. Kerusakan ringan dipotong dari deposit; jika biaya perbaikan lebih besar dari deposit, sisanya akan muncul sebagai tagihan penggantian di halaman akunmu. Laporkan kerusakan sejak awal, karena kejujuran selalu kami hargai dalam penentuan biaya.
MD,
            ],
        ];

        foreach ($articles as [$title, $excerpt, $daysAgo, $body]) {
            Article::create([
                'title' => $title,
                'slug' => Str::slug($title),
                'excerpt' => $excerpt,
                'body' => $body,
                'reading_minutes' => Article::estimateReadingMinutes($body),
                'author_id' => $author?->id,
                'is_published' => true,
                'published_at' => now()->subDays($daysAgo),
            ]);
        }
    }
}
