<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Satu jenis alat camping. Stok yang bisa disewa = total_stock - out_of_service,
 * lalu dikurangi unit yang sedang dipesan pada rentang tanggal tertentu (lihat StockService).
 */
class Item extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'photo_path', 'daily_rate', 'deposit',
        'replacement_cost', 'total_stock', 'out_of_service', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'integer',
            'deposit' => 'integer',
            'replacement_cost' => 'integer',
            'total_stock' => 'integer',
            'out_of_service' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class)->withPivot('qty');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** URL foto alat; jika belum diunggah, pakai ilustrasi bawaan sesuai kategori. */
    public function photoUrl(): string
    {
        if ($this->photo_path) {
            return asset('storage/'.$this->photo_path);
        }

        $slug = $this->category?->slug;
        $file = public_path("images/kategori/{$slug}.svg");

        return asset(is_file($file) ? "images/kategori/{$slug}.svg" : 'images/kategori/umum.svg');
    }

    /** Unit yang secara fisik layak sewa (belum dikurangi pesanan). */
    public function rentableStock(): int
    {
        return max(0, $this->total_stock - $this->out_of_service);
    }
}
