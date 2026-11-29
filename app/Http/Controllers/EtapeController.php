<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Support\ReviewView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtapeController extends Controller
{
    private const PER_PAGE = 4;

    /** GET /etape/{slug}: slug harus salah satu dari config/etapes.php, selain itu 404. */
    public function show(string $slug)
    {
        abort_unless(array_key_exists($slug, config('etapes')), 404);

        return view('etape.'.$slug, ['etape' => $slug]);
    }

    /** GET /etape/{slug}/reviews?page=: {average, count, items, has_more, mine}. Ulasan tersembunyi tidak ikut daftar maupun rata-rata. */
    public function reviews(Request $r, string $slug): JsonResponse
    {
        abort_unless(array_key_exists($slug, config('etapes')), 404);

        $page = max(1, (int) $r->query('page', 1));
        $summary = ReviewView::summary($slug);
        $items = Review::visible()->where('etape_slug', $slug)
            ->with(['user:id,name', 'photos'])
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->forPage($page, self::PER_PAGE)->get()
            ->map(fn ($x) => ReviewView::item($x))->values()->all();

        return response()->json($summary + [
            'items' => $items,
            'has_more' => $summary['count'] > $page * self::PER_PAGE,
            'mine' => ReviewView::mine($r->user()?->id, $slug),
        ]);
    }
}
