<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rider extends Model
{
    protected $fillable = [
        'user_id', 'avatar', 'slug', 'name', 'nick', 'city', 'age', 'dob', 'category', 'categories', 'stance',
        'points', 'sponsor', 'wins', 'podiums', 'comps', 'best_score',
        'bio', 'achievements', 'ig', 'yt', 'tt',
    ];

    protected $casts = [
        'achievements' => 'array',
        'categories' => 'array',
        'dob' => 'date',
        'best_score' => 'float',
    ];

    /**
     * riders.user_id itu unique, padahal satu akun (PIC) bisa mendaftarkan banyak rider.
     * Kembalikan $userId hanya kalau belum dipakai Rider lain; kalau sudah, null supaya insert tidak bentrok.
     */
    public static function freeUserId(?int $userId): ?int
    {
        return $userId && !static::where('user_id', $userId)->exists() ? $userId : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function judgeScores(): HasMany
    {
        return $this->hasMany(JudgeScore::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'name', 'name');
    }

    public function ranking(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Ranking::class);
    }

    public function rankingHistories(): HasMany
    {
        return $this->hasMany(RankingHistory::class);
    }

    public function getRankAttribute(): int
    {
        return static::orderByDesc('points')->pluck('id')->search($this->id) + 1;
    }

    public function getCategoryColorAttribute(): string
    {
        return match ($this->category) {
            'STREET' => 'lime',
            'PARK'   => 'solid',
            'VERT'   => 'red',
            'FLAT'   => 'out',
            default  => 'out',
        };
    }

    /** Usia dihitung dari tanggal lahir bila ada; kalau belum diisi, pakai kolom `age` lama. */
    public function getAgeAttribute($value): ?int
    {
        return $this->dob ? $this->dob->age : ($value !== null ? (int) $value : null);
    }

    public const CATEGORY_LABELS = ['STREET' => 'Street', 'PARK' => 'Park', 'VERT' => 'Vert', 'FLAT' => 'Flatland', 'MINIRAMP' => 'Miniramp'];

    /** Semua kategori rider (kategori utama dulu). Rider lama tanpa `categories` memakai `category` saja. */
    public function getCategoryListAttribute(): array
    {
        $list = array_values(array_unique(array_filter($this->categories ?: [$this->category])));

        return $list ?: array_filter([$this->category]);
    }

    /** Rider yang kategorinya mencakup $category (kategori utama atau salah satu pilihan tambahan). */
    public function scopeInCategory($query, string $category)
    {
        return $query->where(fn ($q) => $q->where('category', $category)->orWhereJsonContains('categories', $category));
    }

    public function getCategoryLabelAttribute(): string
    {
        return collect($this->category_list)->map(fn ($c) => self::CATEGORY_LABELS[$c] ?? $c)->implode(', ');
    }

    public function getInitialsAttribute(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->take(2)
            ->implode('');
    }
}
