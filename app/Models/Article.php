<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Article extends Model
{
    protected $fillable = ['title', 'slug', 'excerpt', 'cover_path', 'body', 'reading_minutes', 'author_id', 'is_published', 'published_at'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Sampul: aset bawaan (images/...) atau unggahan staff (disk public). */
    public function coverUrl(): string
    {
        if (! $this->cover_path) {
            return asset('images/foto/kabut-tenda.webp');
        }

        return str_starts_with($this->cover_path, 'images/') ? asset($this->cover_path) : asset('storage/'.$this->cover_path);
    }

    /** Render Markdown; HTML mentah dari penulis dibuang agar aman dari XSS. */
    public function bodyHtml(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public static function estimateReadingMinutes(string $body): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($body)) / 200));
    }
}
