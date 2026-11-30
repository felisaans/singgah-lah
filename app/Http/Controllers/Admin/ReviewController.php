<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Support\PhotoStore;
use App\Support\ReviewView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** GET /admin/reviews?etape=&hidden=1: semua ulasan (termasuk tersembunyi) untuk moderasi. */
    public function index(Request $r): JsonResponse
    {
        $q = Review::with(['user:id,name', 'photos'])->orderByDesc('updated_at')->orderByDesc('id');
        $etape = (string) $r->query('etape', '');
        if ($etape !== '' && array_key_exists($etape, config('etapes'))) {
            $q->where('etape_slug', $etape);
        }
        if (filter_var($r->query('hidden'), FILTER_VALIDATE_BOOLEAN)) {
            $q->where('is_hidden', true);
        }

        return response()->json($q->get()->map(fn ($x) => ReviewView::item($x))->values()->all());
    }

    /** PATCH /admin/reviews/{id}: balik is_hidden. */
    public function toggle(int $id): JsonResponse
    {
        $rv = Review::findOrFail($id);
        $rv->is_hidden = ! $rv->is_hidden;
        $rv->save();

        return response()->json(['ok' => true, 'is_hidden' => $rv->is_hidden]);
    }

    /** DELETE /admin/review-photos/{id}: hapus baris dan berkasnya. */
    public function destroyPhoto(int $id): JsonResponse
    {
        $p = ReviewPhoto::findOrFail($id);
        $path = $p->path;
        $p->delete();
        PhotoStore::delete($path);

        return response()->json(['ok' => true]);
    }
}
