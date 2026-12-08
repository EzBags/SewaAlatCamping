<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    public const PENDING_PAYMENT = 'pending_payment';

    public const CONFIRMED = 'confirmed';

    public const PICKED_UP = 'picked_up';

    public const RETURNED = 'returned';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const NO_SHOW = 'no_show';

    /** Status yang masih menahan stok. */
    public const HOLDING_STATUSES = [self::PENDING_PAYMENT, self::CONFIRMED, self::PICKED_UP];

    /** Booking belum dibayar otomatis kedaluwarsa setelah sekian menit. */
    public const PAYMENT_WINDOW_MINUTES = 60;

    public const STATUS_LABELS = [
        self::PENDING_PAYMENT => 'Menunggu pembayaran',
        self::CONFIRMED => 'Terkonfirmasi',
        self::PICKED_UP => 'Sedang disewa',
        self::RETURNED => 'Selesai',
        self::CANCELLED => 'Dibatalkan',
        self::EXPIRED => 'Kedaluwarsa',
        self::NO_SHOW => 'Tidak diambil',
    ];

    protected $fillable = [
        'code', 'access_token', 'user_id', 'contact_name', 'contact_email', 'contact_phone',
        'start_date', 'end_date', 'days', 'status', 'payment_status', 'payment_method',
        'payment_ref', 'paid_at', 'subtotal', 'total', 'notes', 'picked_up_at',
        'returned_at', 'id_card_received_at', 'id_card_returned_at', 'late_days', 'late_fee', 'damage_total', 'replacement_due', 'replacement_status',
    ];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'paid_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
            'days' => 'integer',
            'subtotal' => 'integer',
            'total' => 'integer',
            'late_days' => 'integer',
            'late_fee' => 'integer',
            'damage_total' => 'integer',
            'id_card_received_at' => 'datetime',
            'id_card_returned_at' => 'datetime',
            'replacement_due' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BookingLine::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(CancellationRequest::class)->latest();
    }

    public function latestCancellation(): HasOne
    {
        return $this->hasOne(CancellationRequest::class)->latestOfMany();
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    /** Booking milik user: ditautkan langsung atau memakai email yang sama. */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('user_id', $user->id)
            ->orWhere('contact_email', $user->email));
    }

    public function scopeHoldingStock(Builder $query): Builder
    {
        return $query->whereIn('status', self::HOLDING_STATUSES);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null
            && ($this->user_id === $user->id || strcasecmp($this->contact_email, $user->email) === 0);
    }

    public function hasPendingCancellation(): bool
    {
        return $this->cancellations()->where('status', CancellationRequest::PENDING)->exists();
    }

    /** Pembatalan boleh diajukan sebelum alat diambil dan sebelum tanggal mulai lewat. */
    public function canRequestCancellation(): bool
    {
        return in_array($this->status, [self::PENDING_PAYMENT, self::CONFIRMED], true)
            && $this->start_date->gte(today())
            && ! $this->hasPendingCancellation();
    }

    /** Jumlah hari keterlambatan pengembalian dihitung terhadap hari ini. */
    public function lateDays(): int
    {
        return max(0, (int) $this->end_date->copy()->startOfDay()->diffInDays(today(), false));
    }

    /** Saran denda: tarif sewa harian booking ini (sewa ÷ hari) untuk setiap hari telat. */
    public function suggestedLateFee(): int
    {
        return $this->lateDays() * (int) round($this->subtotal / max(1, $this->days));
    }

    /** KTP pelanggan sedang dititipkan di basecamp. */
    public function holdsIdCard(): bool
    {
        return $this->id_card_received_at !== null && $this->id_card_returned_at === null;
    }

    /** Total tagihan setelah pengembalian: kerusakan/kehilangan + denda telat. */
    public function totalCharges(): int
    {
        return $this->damage_total + $this->late_fee;
    }

    /** Pelanggan tidak datang mengambil alat: biaya sewa hangus, stok dilepas. */
    public function markNoShow(): void
    {
        $this->update(['status' => self::NO_SHOW]);

        // Pengajuan pembatalan yang masih menggantung ikut ditutup agar tidak macet.
        $this->cancellations()->where('status', CancellationRequest::PENDING)->update([
            'status' => CancellationRequest::REJECTED,
            'staff_note' => 'Ditutup otomatis: tanggal sewa sudah lewat dan alat tidak diambil.',
            'handled_at' => now(),
        ]);
    }

    public function paymentDeadline(): Carbon
    {
        return $this->created_at->copy()->addMinutes(self::PAYMENT_WINDOW_MINUTES);
    }
}
