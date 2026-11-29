<?php

namespace App\Support;

use App\Models\Review;

class ReviewView
{
    /** Bentuk item ulasan untuk ui.js (kontrak lama withUser). Relasi user dan photos harus sudah dimuat. */
    public static function item(Review $r): array
    {
        return [
            'id' => $r->id,
            'rating' => (int) $r->rating,
            'comment' => (string) $r->comment,
            'photos' => $r->photos->map(fn ($p) => ['id' => $p->id, 'path' => $p->path])->values()->all(),
            'name' => $r->user?->name ?? '?',
            'sample' => false,
            'is_hidden' => (bool) $r->is_hidden,
            'etape_slug' => $r->etape_slug,
            'created_at' => $r->created_at?->toIso8601String(),
            'updated_at' => $r->updated_at?->toIso8601String(),
        ];
    }

    public static function summary(string $slug): array
    {
        $q = Review::visible()->where('etape_slug', $slug);
        $count = (clone $q)->count();

        return ['average' => $count ? round((float) (clone $q)->avg('rating'), 1) : 0, 'count' => $count];
    }

    public static function mine(?int $userId, string $slug): ?array
    {
        if (! $userId) {
            return null;
        }
        $r = Review::with(['user:id,name', 'photos'])->where('user_id', $userId)->where('etape_slug', $slug)->first();

        return $r ? self::item($r) : null;
    }
}
