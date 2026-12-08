<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Item;
use App\Models\Package;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Proses bisnis utama booking: buat, bayar (sandbox), ambil, kembalikan, batalkan.
 * Setiap perubahan status oleh staff dicatat ke ActivityLogger.
 */
class BookingService
{
    public const MAX_DAYS = 14;

    public function __construct(private StockService $stock) {}

    /**
     * Membuat booking baru setelah memastikan stok cukup untuk rentang tanggal.
     *
     * @param  array{start_date:string,end_date:string,items?:array<int,int>,packages?:array<int,int>,contact_name:string,contact_email:string,contact_phone:string,notes?:string|null}  $data
     */
    public function create(array $data, ?User $user = null): Booking
    {
        $start = CarbonImmutable::parse($data['start_date'])->startOfDay();
        $end = CarbonImmutable::parse($data['end_date'])->startOfDay();
        $days = $start->diffInDays($end) + 1;

        $itemQtys = $this->cleanQuantities($data['items'] ?? []);
        $packageQtys = $this->cleanQuantities($data['packages'] ?? []);

        if (! $itemQtys && ! $packageQtys) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu alat atau paket.']);
        }

        if ($this->hasUnpaidReplacement($user, $data['contact_email'])) {
            throw ValidationException::withMessages(['items' => 'Masih ada tagihan penggantian alat rusak/hilang yang belum lunas. Lunasi dulu dari halaman akun sebelum membuat reservasi baru.']);
        }

        $this->stock->expireStaleBookings();
        $needs = $this->stock->expandSelection($itemQtys, $packageQtys);

        return DB::transaction(function () use ($data, $user, $start, $end, $days, $itemQtys, $packageQtys, $needs) {
            // Kunci baris alat SEBELUM membaca data lain. Di MySQL (REPEATABLE READ) snapshot
            // transaksi dibuat pada SELECT biasa pertama; kalau kunci diambil belakangan, pemesan
            // kedua tidak melihat booking yang baru disimpan pemesan pertama dan stok bisa jebol.
            Item::whereIn('id', array_keys($needs))->orderBy('id')->lockForUpdate()->get();

            $items = Item::active()->whereIn('id', array_keys($itemQtys))->get()->keyBy('id');
            $packages = Package::active()->with('items')->whereIn('id', array_keys($packageQtys))->get()->keyBy('id');

            if ($items->count() !== count($itemQtys) || $packages->count() !== count($packageQtys)) {
                throw ValidationException::withMessages(['items' => 'Ada alat atau paket yang sudah tidak tersedia. Muat ulang halaman lalu pilih lagi.']);
            }

            if ($errors = $this->stock->shortages($needs, $start, $end)) {
                throw ValidationException::withMessages(['items' => $errors]);
            }

            $lines = [];
            foreach ($items as $item) {
                $qty = $itemQtys[$item->id];
                $lines[] = [
                    'item_id' => $item->id, 'name' => $item->name, 'qty' => $qty,
                    'daily_rate' => $item->daily_rate,
                    'line_total' => $item->daily_rate * $qty * $days,
                ];
            }
            foreach ($packages as $package) {
                $qty = $packageQtys[$package->id];
                $lines[] = [
                    'package_id' => $package->id, 'name' => $package->name, 'qty' => $qty,
                    'daily_rate' => $package->daily_rate,
                    'line_total' => $package->daily_rate * $qty * $days,
                ];
            }

            $subtotal = array_sum(array_column($lines, 'line_total'));

            $booking = Booking::create([
                'code' => $this->generateCode(),
                'access_token' => Str::random(40),
                'user_id' => $user?->id,
                'contact_name' => $data['contact_name'],
                'contact_email' => Str::lower($data['contact_email']),
                'contact_phone' => $data['contact_phone'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => $days,
                'status' => Booking::PENDING_PAYMENT,
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                'total' => $subtotal, // tanpa deposit uang: jaminannya KTP asli saat ambil
                'notes' => $data['notes'] ?? null,
            ]);

            $booking->lines()->createMany($lines);

            return $booking;
        });
    }

    /** Pelanggan wajib melunasi penggantian alat rusak/hilang sebelum boleh menyewa lagi. */
    public function hasUnpaidReplacement(?User $user, string $email): bool
    {
        return Booking::where('replacement_status', 'unpaid')
            ->where(fn ($q) => $q->where('contact_email', Str::lower($email))
                ->when($user, fn ($q) => $q->orWhere('user_id', $user->id)->orWhere('contact_email', $user->email)))
            ->exists();
    }

    /** Simulasi pembayaran sandbox berhasil. */
    public function markPaid(Booking $booking, string $method): void
    {
        if ($booking->status !== Booking::PENDING_PAYMENT) {
            throw ValidationException::withMessages(['payment' => 'Booking ini tidak sedang menunggu pembayaran.']);
        }

        if ($booking->created_at->lt(now()->subMinutes(Booking::PAYMENT_WINDOW_MINUTES))) {
            $booking->update(['status' => Booking::EXPIRED]);
            throw ValidationException::withMessages(['payment' => 'Batas waktu pembayaran sudah lewat. Silakan buat reservasi baru.']);
        }

        $booking->update([
            'status' => Booking::CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => $method,
            'payment_ref' => 'SBX-'.strtoupper(Str::random(10)),
            'paid_at' => now(),
        ]);
    }

    /** Serah terima alat. Staff wajib sudah menerima KTP asli pemesan sebagai jaminan. */
    public function markPickedUp(Booking $booking, bool $idCardReceived = false): void
    {
        if (! $idCardReceived) {
            throw ValidationException::withMessages(['id_card' => 'Terima dan cocokkan KTP asli pemesan sebagai jaminan sebelum menyerahkan alat.']);
        }
        if ($booking->status !== Booking::CONFIRMED) {
            throw ValidationException::withMessages(['status' => 'Hanya booking terkonfirmasi yang bisa diserahkan.']);
        }
        if ($booking->start_date->isFuture()) {
            throw ValidationException::withMessages(['status' => 'Alat baru bisa diserahkan mulai '.$booking->start_date->translatedFormat('j F Y').'.']);
        }
        if ($booking->hasPendingCancellation()) {
            throw ValidationException::withMessages(['status' => 'Selesaikan dulu pengajuan pembatalan pada booking ini.']);
        }

        $booking->update(['status' => Booking::PICKED_UP, 'picked_up_at' => now(), 'id_card_received_at' => now()]);
        ActivityLogger::log('booking.picked_up', "Menyerahkan alat booking {$booking->code} ke {$booking->contact_name}, KTP diterima sebagai jaminan", $booking);
    }

    /** Staff menandai pelanggan tidak datang. Stok dilepas, biaya sewa hangus. */
    public function markNoShow(Booking $booking): void
    {
        if ($booking->status !== Booking::CONFIRMED) {
            throw ValidationException::withMessages(['status' => 'Hanya booking terkonfirmasi yang bisa ditandai tidak diambil.']);
        }
        if ($booking->start_date->isFuture()) {
            throw ValidationException::withMessages(['status' => 'Tanggal ambil belum tiba, pelanggan masih bisa datang.']);
        }

        $booking->markNoShow();
        ActivityLogger::log('booking.no_show', "Menandai booking {$booking->code} tidak diambil pelanggan", $booking);
    }

    /**
     * Pengembalian alat + pemeriksaan kondisi.
     * Biaya rusak/hilang dan denda telat menjadi tagihan wajib; KTP ditahan sampai tagihan lunas.
     *
     * @param  array<int, array{condition:string,qty:int,charge:int,note?:string|null,remove_from_stock?:bool}>  $conditions  item_id => kondisi
     */
    public function processReturn(Booking $booking, array $conditions, ?int $lateFee = null): void
    {
        if ($booking->status !== Booking::PICKED_UP) {
            throw ValidationException::withMessages(['status' => 'Hanya booking yang sedang disewa yang bisa dikembalikan.']);
        }

        $booking->load('lines.package.items');
        $usage = $this->stock->bookingUsage($booking);

        $lateDays = $booking->lateDays();
        $lateFee = $lateDays > 0 ? max(0, $lateFee ?? $booking->suggestedLateFee()) : 0;

        DB::transaction(function () use ($booking, $conditions, $usage, $lateDays, $lateFee) {
            $damageTotal = 0;

            foreach ($conditions as $itemId => $row) {
                if (($row['condition'] ?? 'baik') === 'baik' || ! isset($usage[$itemId])) {
                    continue;
                }

                $qty = min(max(1, (int) $row['qty']), $usage[$itemId]);
                $charge = max(0, (int) $row['charge']);
                $remove = (bool) ($row['remove_from_stock'] ?? false);

                $booking->damageReports()->create([
                    'item_id' => $itemId,
                    'type' => $row['condition'] === 'hilang' ? 'hilang' : 'rusak',
                    'qty' => $qty,
                    'description' => $row['note'] ?? null,
                    'charge_amount' => $charge,
                    'removed_from_stock' => $remove,
                    'reported_by' => Auth::id(),
                ]);

                if ($remove) {
                    $item = Item::lockForUpdate()->find($itemId);
                    $item?->update(['out_of_service' => min($item->total_stock, $item->out_of_service + $qty)]);
                }

                $damageTotal += $charge;
            }

            // Tanpa deposit: seluruh biaya kerusakan + denda telat menjadi tagihan wajib.
            // Tanpa tagihan, KTP langsung dikembalikan; dengan tagihan, KTP ditahan sampai lunas.
            $due = $damageTotal + $lateFee;

            $booking->update([
                'status' => Booking::RETURNED,
                'returned_at' => now(),
                'late_days' => $lateDays,
                'late_fee' => $lateFee,
                'damage_total' => $damageTotal,
                'id_card_returned_at' => $due > 0 ? null : now(),
                'replacement_due' => $due,
                'replacement_status' => $due > 0 ? 'unpaid' : 'none',
            ]);
        });

        $summary = $booking->damage_total > 0
            ? 'dengan temuan kerusakan/kehilangan '.rupiah($booking->damage_total)
            : 'dalam kondisi baik';
        if ($booking->late_days > 0) {
            $summary .= ", telat {$booking->late_days} hari (denda ".rupiah($booking->late_fee).')';
        }
        ActivityLogger::log('booking.returned', "Menerima pengembalian booking {$booking->code} {$summary}", $booking);
    }

    public function markReplacementPaid(Booking $booking, bool $byStaff): void
    {
        if ($booking->replacement_status !== 'unpaid') {
            throw ValidationException::withMessages(['replacement' => 'Tidak ada tagihan penggantian yang perlu dibayar.']);
        }

        // Tagihan lunas = KTP jaminan dikembalikan.
        $booking->update(['replacement_status' => 'paid', 'id_card_returned_at' => now()]);

        if ($byStaff) {
            ActivityLogger::log('replacement.paid', "Menandai lunas tagihan booking {$booking->code} sebesar ".rupiah($booking->replacement_due).' dan mengembalikan KTP', $booking);
        }
    }

    public function requestCancellation(Booking $booking, User $user, string $reason): CancellationRequest
    {
        if (! $booking->canRequestCancellation()) {
            throw ValidationException::withMessages(['reason' => 'Booking ini tidak bisa diajukan pembatalan (sudah diambil, lewat tanggal mulai, atau masih ada pengajuan yang menunggu).']);
        }

        return $booking->cancellations()->create([
            'user_id' => $user->id,
            'reason' => $reason,
            'status' => CancellationRequest::PENDING,
        ]);
    }

    /**
     * Saran nominal refund sesuai kebijakan:
     * ≥3 hari sebelum mulai = 100% biaya sewa; 1–2 hari = 50%; hari H = tidak ada refund.
     */
    public function suggestedRefund(Booking $booking): int
    {
        if ($booking->payment_status !== 'paid') {
            return 0;
        }

        $daysBefore = (int) today()->diffInDays($booking->start_date, false);

        return match (true) {
            $daysBefore >= 3 => $booking->total,
            $daysBefore >= 1 => intdiv($booking->total, 2),
            default => 0,
        };
    }

    public function approveCancellation(CancellationRequest $request, int $refundAmount, string $note): void
    {
        $this->assertPending($request);
        $booking = $request->booking;

        if (! in_array($booking->status, [Booking::PENDING_PAYMENT, Booking::CONFIRMED], true)) {
            throw ValidationException::withMessages(['refund_amount' => 'Booking sudah berstatus '.$booking->statusLabel().' sehingga tidak bisa dibatalkan.']);
        }

        $refundAmount = $booking->payment_status === 'paid' ? min($refundAmount, $booking->total) : 0;

        DB::transaction(function () use ($request, $booking, $refundAmount, $note) {
            $request->update([
                'status' => CancellationRequest::APPROVED,
                'refund_amount' => $refundAmount,
                'staff_note' => $note,
                'handled_by' => Auth::id(),
                'handled_at' => now(),
            ]);

            // Status cancelled tidak termasuk HOLDING_STATUSES, sehingga stok otomatis dilepas.
            $booking->update([
                'status' => Booking::CANCELLED,
                'payment_status' => $booking->payment_status === 'paid' && $refundAmount > 0 ? 'refunded' : $booking->payment_status,
            ]);
        });

        ActivityLogger::log('cancellation.approved', "Menyetujui pembatalan {$booking->code}, refund ".rupiah($refundAmount), $booking);
    }

    public function rejectCancellation(CancellationRequest $request, string $note): void
    {
        $this->assertPending($request);

        $request->update([
            'status' => CancellationRequest::REJECTED,
            'staff_note' => $note,
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ]);

        ActivityLogger::log('cancellation.rejected', "Menolak pembatalan {$request->booking->code}", $request->booking);
    }

    private function assertPending(CancellationRequest $request): void
    {
        if ($request->status !== CancellationRequest::PENDING) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }
    }

    /** @return array<int,int> */
    private function cleanQuantities(array $raw): array
    {
        $clean = [];
        foreach ($raw as $id => $qty) {
            $qty = (int) $qty;
            if ((int) $id > 0 && $qty > 0) {
                $clean[(int) $id] = $qty;
            }
        }

        return $clean;
    }

    private function generateCode(): string
    {
        // Tanpa huruf/angka yang mirip (0/O, 1/I) agar mudah dibacakan di telepon.
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $code = 'BW-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}
