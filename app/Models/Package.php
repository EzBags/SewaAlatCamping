<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Paket sewa = bundel beberapa alat dengan tarif harian khusus.
 * Memesan 1 paket memakai stok setiap alat penyusunnya sesuai pivot qty.
 */
class Package extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'daily_rate', 'deposit', 'is_active'];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'integer',
            'deposit' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->withPivot('qty');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Harga normal jika alat disewa satuan, untuk menunjukkan hemat paket. */
    public function normalDailyRate(): int
    {
        return (int) $this->items->sum(fn (Item $item) => $item->daily_rate * $item->pivot->qty);
    }
}
