<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Item;
use App\Models\Package;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Riwayat transaksi 12 bulan terakhir untuk mengisi grafik, plus beberapa booking
 * demo dengan kode tetap agar mudah dicoba saat presentasi.
 */
class BookingSeeder extends Seeder
{
    public function __construct(private BookingService $service) {}

    public function run(): void
    {
        mt_srand(2026);
        // Daftar nama statis (tanpa Faker) agar seeder juga jalan di server produksi (composer --no-dev).
        $first = ['Andi', 'Budi', 'Citra', 'Dewi', 'Eka', 'Fajar', 'Gilang', 'Hana', 'Indra', 'Joko', 'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rani', 'Satria', 'Tiara', 'Wahyu', 'Yogi', 'Zahra'];
        $last = ['Saputra', 'Wulandari', 'Nugroho', 'Hidayat', 'Permata', 'Siregar', 'Kusuma', 'Pangestu', 'Rahmawati', 'Setiawan', 'Harahap', 'Utami'];
        $reasons = ['Jadwal kantor berubah mendadak.', 'Cuaca buruk, jalur pendakian ditutup.', 'Salah satu anggota sakit.', 'Rencana diganti ke tanggal lain.'];

        $staff = User::where('email', 'staff@demo.test')->first();
        $admin = User::where('email', 'admin@demo.test')->first();
        $demoUser = User::where('email', 'user@demo.test')->first();
        $items = Item::all();
        $packages = Package::all();

        // ---- Riwayat acak ------------------------------------------------------
        for ($i = 0; $i < 90; $i++) {
            $start = today()->subDays(mt_rand(3, 360));
            $end = $start->copy()->addDays(mt_rand(0, 3));
            $selection = $this->randomSelection($items, $packages);

            $booking = $this->make([
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'contact_name' => ($fn = $first[mt_rand(0, count($first) - 1)]).' '.$last[mt_rand(0, count($last) - 1)],
                'contact_email' => strtolower($fn).mt_rand(10, 99).'@contoh.id',
                'contact_phone' => '08'.mt_rand(1100000000, 1399999999),
            ] + $selection);

            if (! $booking) {
                continue;
            }

            $createdAt = $start->copy()->subDays(mt_rand(1, 14))->setTime(mt_rand(7, 21), mt_rand(0, 59));
            $roll = mt_rand(1, 100);

            if ($roll <= 8) {
                $booking->update(['status' => Booking::EXPIRED]);
            } elseif ($roll <= 18) {
                $this->paid($booking, $createdAt);
                $reqAt = $createdAt->copy()->addDays(mt_rand(0, 2));
                $approved = $roll <= 15;
                $refund = $approved ? $this->service->suggestedRefund($booking) : 0;
                CancellationRequest::create([
                    'booking_id' => $booking->id,
                    'reason' => $reasons[mt_rand(0, count($reasons) - 1)],
                    'status' => $approved ? CancellationRequest::APPROVED : CancellationRequest::REJECTED,
                    'refund_amount' => $refund,
                    'staff_note' => $approved ? 'Refund '.rupiah($refund).' ditransfer ke rekening pemesan (sandbox).' : 'Pengajuan melewati batas H-1 dan alat sudah disiapkan.',
                    'handled_by' => $staff->id,
                    'handled_at' => $reqAt->copy()->addHours(3),
                    'created_at' => $reqAt,
                    'updated_at' => $reqAt,
                ]);
                if ($approved) {
                    $booking->update(['status' => Booking::CANCELLED, 'payment_status' => $refund > 0 ? 'refunded' : 'paid']);
                } else {
                    $this->returned($booking);
                }
            } else {
                $this->paid($booking, $createdAt);
                $this->returned($booking);
            }

            $booking->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }

        // ---- Booking demo dengan kode tetap ------------------------------------
        $tenda2 = Item::where('slug', 'tenda-dome-2-orang')->first();
        $sbPolar = Item::where('slug', 'sleeping-bag-polar')->first();
        $carrier = Item::where('slug', 'carrier-60-l')->first();
        $pendaki = Package::where('slug', 'paket-pendaki-berdua')->first();
        $keluarga = Package::where('slug', 'paket-kemah-keluarga')->first();
        $solo = Package::where('slug', 'paket-pendaki-solo')->first();
        $contact = ['contact_name' => $demoUser->name, 'contact_email' => $demoUser->email, 'contact_phone' => $demoUser->phone];

        // 1) Terkonfirmasi, mulai minggu depan: coba Cek Booking & ajukan pembatalan.
        $b = $this->make(['start_date' => today()->addDays(7)->toDateString(), 'end_date' => today()->addDays(8)->toDateString(), 'packages' => [$pendaki->id => 1], 'items' => [$carrier->id => 2]] + $contact, $demoUser, 'BW-TENDA2');
        $this->paid($b, now()->subDay());

        // 2) Sedang disewa, kembali besok.
        $b = $this->make(['start_date' => today()->subDay()->toDateString(), 'end_date' => today()->addDay()->toDateString(), 'items' => [$tenda2->id => 1, $sbPolar->id => 2]] + $contact, $demoUser, 'BW-KEMAH4');
        $this->paid($b, now()->subDays(4));
        $b->update(['status' => Booking::PICKED_UP, 'picked_up_at' => today()->subDay()->setTime(8, 15), 'id_card_received_at' => today()->subDay()->setTime(8, 15)]);

        // 3) Pengajuan pembatalan menunggu keputusan staff.
        $b = $this->make(['start_date' => today()->addDays(14)->toDateString(), 'end_date' => today()->addDays(16)->toDateString(), 'packages' => [$keluarga->id => 1]] + $contact, $demoUser, 'BW-BATAL5');
        $this->paid($b, now()->subDays(2));
        $b->cancellations()->create(['user_id' => $demoUser->id, 'reason' => 'Acara keluarga diundur ke bulan depan karena ada saudara yang sakit.', 'status' => CancellationRequest::PENDING]);

        // 4) Selesai dengan kerusakan → tagihan penggantian belum dibayar (dibuat setelah booking lain milik user demo,
        //    karena tagihan yang belum lunas memblokir reservasi baru).
        $b = $this->make(['start_date' => today()->subDays(12)->toDateString(), 'end_date' => today()->subDays(10)->toDateString(), 'packages' => [$solo->id => 1]] + $contact, $demoUser, 'BW-RUSAK7');
        $this->paid($b, now()->subDays(15));
        $b->update(['status' => Booking::PICKED_UP, 'picked_up_at' => today()->subDays(12)->setTime(9, 0), 'id_card_received_at' => today()->subDays(12)->setTime(9, 0)]);
        $matrasAngin = Item::where('slug', 'matras-angin')->first();
        $pole = Item::where('slug', 'trekking-pole-sepasang')->first();
        $b->damageReports()->createMany([
            ['item_id' => $matrasAngin->id, 'type' => 'rusak', 'qty' => 1, 'description' => 'Bocor halus di sambungan katup, tidak bisa menahan angin.', 'charge_amount' => 150000, 'removed_from_stock' => true, 'reported_by' => $staff->id],
            ['item_id' => $pole->id, 'type' => 'hilang', 'qty' => 1, 'description' => 'Trekking pole tidak ikut dikembalikan, menurut pelanggan tertinggal di pos 3.', 'charge_amount' => $pole->replacement_cost, 'removed_from_stock' => true, 'reported_by' => $staff->id],
        ]);
        $matrasAngin->increment('out_of_service');
        $pole->increment('out_of_service');
        $damage = 150000 + $pole->replacement_cost;
        $b->update([
            'status' => Booking::RETURNED, 'returned_at' => today()->subDays(10)->setTime(16, 40), 'damage_total' => $damage,
            'replacement_due' => $damage, 'replacement_status' => 'unpaid',
        ]);

        // 5) Pengambilan hari ini oleh pelanggan lain (muncul di "Sewa hari ini").
        foreach (['Rizky Pratama' => [$tenda2->id => 2, $sbPolar->id => 4], 'Ayu Lestari' => [$carrier->id => 1]] as $name => $sel) {
            $b = $this->make(['start_date' => today()->toDateString(), 'end_date' => today()->addDays(2)->toDateString(), 'items' => $sel,
                'contact_name' => $name, 'contact_email' => strtolower(explode(' ', $name)[0]).'@contoh.id', 'contact_phone' => '0812'.mt_rand(10000000, 99999999)]);
            $this->paid($b, now()->subDays(3));
        }

        // 5b) Sedang disewa dan telat kembali 2 hari: coba denda keterlambatan di form pengembalian.
        $b = $this->make(['start_date' => today()->subDays(4)->toDateString(), 'end_date' => today()->subDays(2)->toDateString(), 'items' => [$carrier->id => 1, $sbPolar->id => 1],
            'contact_name' => 'Galih Permana', 'contact_email' => 'galih@contoh.id', 'contact_phone' => '081355566677'], null, 'BW-TELAT3');
        $this->paid($b, now()->subDays(6));
        $b->update(['status' => Booking::PICKED_UP, 'picked_up_at' => today()->subDays(4)->setTime(7, 30), 'id_card_received_at' => today()->subDays(4)->setTime(7, 30)]);

        // 6) Pembatalan menunggu dari tamu lain.
        $b = $this->make(['start_date' => today()->addDays(5)->toDateString(), 'end_date' => today()->addDays(6)->toDateString(), 'packages' => [$pendaki->id => 1],
            'contact_name' => 'Dimas Saputra', 'contact_email' => 'dimas@contoh.id', 'contact_phone' => '081377788899']);
        $this->paid($b, now()->subDays(1));
        $b->cancellations()->create(['reason' => 'Jalur Gunung Prau ditutup sementara karena cuaca ekstrem.', 'status' => CancellationRequest::PENDING]);

        // ---- Catatan tindakan staff -------------------------------------------
        $logs = [
            [$staff, 'booking.picked_up', 'Menyerahkan alat booking BW-KEMAH4 ke '.$demoUser->name, now()->subDay()->setTime(8, 15)],
            [$staff, 'booking.returned', 'Menerima pengembalian booking BW-RUSAK7 dengan temuan kerusakan/kehilangan '.rupiah($damage), now()->subDays(10)->setTime(16, 40)],
            [$staff, 'item.updated', 'Mengubah alat Matras Angin: unit rusak bertambah 1', now()->subDays(10)->setTime(16, 45)],
            [$staff, 'article.created', 'Menulis artikel "Merawat sleeping bag supaya tetap hangat"', now()->subDays(5)->setTime(10, 5)],
            [$admin, 'user.created', 'Membuat akun staff@demo.test sebagai Staff', now()->subDays(60)->setTime(9, 0)],
            [$staff, 'cancellation.approved', 'Menyetujui pembatalan booking pelanggan, refund sesuai kebijakan H-3', now()->subDays(20)->setTime(14, 30)],
        ];
        foreach ($logs as [$user, $action, $desc, $at]) {
            ActivityLog::create(['user_id' => $user->id, 'action' => $action, 'description' => $desc, 'ip_address' => '127.0.0.1', 'created_at' => $at]);
        }
    }

    private function make(array $data, ?User $user = null, ?string $code = null): ?Booking
    {
        try {
            $booking = $this->service->create($data, $user);
        } catch (ValidationException) {
            return null; // stok tidak cukup di tanggal acak itu, lewati
        }

        if ($code) {
            $booking->update(['code' => $code]);
        }

        return $booking;
    }

    private function paid(Booking $booking, Carbon $at): void
    {
        $booking->update([
            'status' => Booking::CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => collect(['Virtual Account BCA', 'QRIS', 'E-wallet (GoPay/OVO/DANA)'])->random(),
            'payment_ref' => 'SBX-'.strtoupper(Str::random(10)),
            'paid_at' => $at,
        ]);
    }

    private function returned(Booking $booking): void
    {
        $booking->update([
            'status' => Booking::RETURNED,
            'picked_up_at' => $booking->start_date->copy()->setTime(8, 0),
            'returned_at' => $booking->end_date->copy()->setTime(17, 0),
            'id_card_received_at' => $booking->start_date->copy()->setTime(8, 0),
            'id_card_returned_at' => $booking->end_date->copy()->setTime(17, 0),
        ]);
    }

    private function randomSelection($items, $packages): array
    {
        if (mt_rand(1, 100) <= 45) {
            return ['packages' => [$packages->random()->id => 1], 'items' => []];
        }

        $selection = [];
        foreach ($items->random(mt_rand(1, 4)) as $item) {
            $selection[$item->id] = mt_rand(1, 2);
        }

        return ['items' => $selection, 'packages' => []];
    }
}
