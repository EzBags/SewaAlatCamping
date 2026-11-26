<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Item;
use App\Models\Package;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Menghitung ketersediaan stok per rentang tanggal.
 *
 * Aturan:
 * - Tanggal sewa inklusif: alat dianggap terpakai dari start_date sampai end_date.
 * - Booking yang menahan stok: pending_payment (belum kedaluwarsa), confirmed, picked_up.
 * - Paket di-"ekspansi" menjadi alat penyusunnya (qty paket x qty pivot).
 * - Stok tersedia = (total_stock - out_of_service) - puncak pemakaian harian pada rentang tersebut.
 *   Memakai puncak harian (bukan jumlah total) agar dua booking yang tidak bertumpuk
 *   di hari yang sama tidak saling mengurangi stok.
 */
class StockService
{
    /** Ubah booking yang melewati batas waktu bayar menjadi expired agar stoknya lepas. */
    public function expireStaleBookings(): int
    {
        return Booking::query()
            ->where('status', Booking::PENDING_PAYMENT)
            ->where('created_at', '<', now()->subMinutes(Booking::PAYMENT_WINDOW_MINUTES))
            ->update(['status' => Booking::EXPIRED, 'updated_at' => now()]);
    }

    /**
     * Gabungkan pilihan alat & paket menjadi kebutuhan per alat.
     *
     * @param  array<int,int>  $itemQtys  item_id => qty
     * @param  array<int,int>  $packageQtys  package_id => qty
     * @return array<int,int> item_id => qty
     */
    public function expandSelection(array $itemQtys, array $packageQtys): array
    {
        $needs = [];

        foreach ($itemQtys as $itemId => $qty) {
            if ($qty > 0) {
                $needs[$itemId] = ($needs[$itemId] ?? 0) + $qty;
            }
        }

        $packageQtys = array_filter($packageQtys, fn ($q) => $q > 0);
        if ($packageQtys) {
            $packages = Package::with('items')->whereIn('id', array_keys($packageQtys))->get();
            foreach ($packages as $package) {
                foreach ($package->items as $item) {
                    $needs[$item->id] = ($needs[$item->id] ?? 0) + $item->pivot->qty * $packageQtys[$package->id];
                }
            }
        }

        return $needs;
    }

    /**
     * Puncak unit terpakai per alat pada rentang tanggal.
     *
     * @return array<int,int> item_id => qty
     */
    public function peakReserved(CarbonImmutable $start, CarbonImmutable $end, ?int $excludeBookingId = null): array
    {
        $bookings = Booking::query()
            ->holdingStock()
            ->where(fn ($q) => $q
                ->where('status', '!=', Booking::PENDING_PAYMENT)
                ->orWhere('created_at', '>=', now()->subMinutes(Booking::PAYMENT_WINDOW_MINUTES)))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->when($excludeBookingId, fn ($q) => $q->whereKeyNot($excludeBookingId))
            ->with('lines.package.items')
            ->get();

        /** @var array<string, array<int,int>> $perDay tanggal => [item_id => qty] */
        $perDay = [];

        foreach ($bookings as $booking) {
            $usage = $this->bookingUsage($booking);
            $from = max($booking->start_date->toDateString(), $start->toDateString());
            $to = min($booking->end_date->toDateString(), $end->toDateString());

            foreach (CarbonPeriod::create($from, $to) as $day) {
                $key = $day->toDateString();
                foreach ($usage as $itemId => $qty) {
                    $perDay[$key][$itemId] = ($perDay[$key][$itemId] ?? 0) + $qty;
                }
            }
        }

        $peak = [];
        foreach ($perDay as $items) {
            foreach ($items as $itemId => $qty) {
                $peak[$itemId] = max($peak[$itemId] ?? 0, $qty);
            }
        }

        return $peak;
    }

    /** Unit alat yang dipakai satu booking (paket sudah diekspansi). */
    public function bookingUsage(Booking $booking): array
    {
        $usage = [];
        foreach ($booking->lines as $line) {
            if ($line->item_id) {
                $usage[$line->item_id] = ($usage[$line->item_id] ?? 0) + $line->qty;
            } elseif ($line->package) {
                foreach ($line->package->items as $item) {
                    $usage[$item->id] = ($usage[$item->id] ?? 0) + $item->pivot->qty * $line->qty;
                }
            }
        }

        return $usage;
    }

    /**
     * Sisa unit per alat aktif untuk rentang tanggal.
     *
     * @return Collection<int,int> item_id => sisa unit
     */
    public function availableItems(CarbonImmutable $start, CarbonImmutable $end, ?int $excludeBookingId = null): Collection
    {
        $reserved = $this->peakReserved($start, $end, $excludeBookingId);

        return Item::active()->get()->mapWithKeys(fn (Item $item) => [
            $item->id => max(0, $item->rentableStock() - ($reserved[$item->id] ?? 0)),
        ]);
    }

    /**
     * Berapa paket yang masih bisa dipesan, dibatasi alat penyusun yang paling sedikit.
     *
     * @return Collection<int,int> package_id => sisa paket
     */
    public function availablePackages(Collection $itemAvailability): Collection
    {
        return Package::active()->with('items')->get()->mapWithKeys(function (Package $package) use ($itemAvailability) {
            $max = $package->items->isEmpty() ? 0 : PHP_INT_MAX;
            foreach ($package->items as $item) {
                $max = min($max, intdiv($itemAvailability[$item->id] ?? 0, max(1, $item->pivot->qty)));
            }

            return [$package->id => $max];
        });
    }

    /**
     * Cek apakah pilihan muat di stok. Mengembalikan daftar pesan galat (kosong = aman).
     *
     * @param  array<int,int>  $needs  item_id => qty hasil expandSelection()
     * @return list<string>
     */
    public function shortages(array $needs, CarbonImmutable $start, CarbonImmutable $end, ?int $excludeBookingId = null): array
    {
        $available = $this->availableItems($start, $end, $excludeBookingId);
        $names = Item::whereIn('id', array_keys($needs))->pluck('name', 'id');
        $errors = [];

        foreach ($needs as $itemId => $qty) {
            $left = $available[$itemId] ?? 0;
            if ($qty > $left) {
                $errors[] = sprintf(
                    '%s hanya tersisa %d unit pada %s–%s, sedangkan pesanan butuh %d unit.',
                    $names[$itemId] ?? 'Alat', $left,
                    $start->translatedFormat('j M'), $end->translatedFormat('j M Y'), $qty
                );
            }
        }

        return $errors;
    }
}
