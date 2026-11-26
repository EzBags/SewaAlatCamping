<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingLine extends Model
{
    protected $fillable = ['booking_id', 'item_id', 'package_id', 'name', 'qty', 'daily_rate', 'deposit', 'line_total'];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'daily_rate' => 'integer',
            'deposit' => 'integer',
            'line_total' => 'integer',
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

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
