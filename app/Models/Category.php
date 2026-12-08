<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    /** Foto suasana per kategori (aset statis di public/images/foto). */
    public const PHOTOS = [
        'tenda' => 'tenda.webp',
        'perlengkapan-tidur' => 'tidur.webp',
        'peralatan-masak' => 'masak.webp',
        'carrier-ransel' => 'carrier.webp',
        'penerangan-navigasi' => 'navigasi.webp',
        'perabot-kemah' => 'perabot.webp',
    ];

    public function photoUrl(): string
    {
        return asset('images/foto/'.(self::PHOTOS[$this->slug] ?? 'kabut-tenda.webp'));
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
