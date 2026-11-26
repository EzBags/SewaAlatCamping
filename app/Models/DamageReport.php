<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan alat yang kembali dalam kondisi rusak atau hilang. */
class DamageReport extends Model
{
    public const TYPE_LABELS = ['rusak' => 'Rusak', 'hilang' => 'Hilang'];

    protected $fillable = ['booking_id', 'item_id', 'type', 'qty', 'description', 'charge_amount', 'removed_from_stock', 'reported_by'];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'charge_amount' => 'integer',
            'removed_from_stock' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }
}
