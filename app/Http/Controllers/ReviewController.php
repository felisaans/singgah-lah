<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Support\Bi;
use App\Support\PhotoStore;
use App\Support\ReviewView;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /** POST /etape/{slug}/review: ubah-atau-buat (satu ulasan per pengguna per etape). */
    public function store(Request $r, string $slug): JsonResponse
    {
        abort_unless(array_key_exists($slug, config('etapes')), 404);
        $u = $r->user();
        abort_if($u->isAdmin(), 403);

        $rating = $r->input('rating');
        $comment = trim((string) $r->input('comment'));
        $remove = array_map('intval', (array) $r->input('remove_photos', []));
        $files = array_values(array_filter((array) $r->file('photos', [])));

        $err = [];
        if (! is_numeric($rating) || (int) $rating != $rating || $rating < 1 || $rating > 5) {
            $err['rating'] = Bi::RATING;
        }
        if (mb_strlen($comment) > 1000) {
            $err['comment'] = Bi::COMMENT;
        }

        $mine = Review::with('photos')->where('user_id', $u->id)->where('etape_slug', $slug)->first();
        $keep = $mine ? $mine->photos->whereNotIn('id', $remove)->count() : 0;
        if ($files && ! PhotoStore::available()) {
            $err['photos'] = Bi::PHOTO_OFF;
        } elseif ($keep + count($files) > 4) {
            $err['photos'] = Bi::PHOTOS_MAX;
        } else {
            foreach ($files as $f) {
                if (! PhotoStore::valid($f)) {
                    $err['photos'] = Bi::PHOTO_BAD;
                    break;
                }
            }
        }
        if ($err) {
            return Bi::invalid($err);
        }

        $written = [];
        $drop = [];
        try {
            [$review, $isNew] = DB::transaction(function () use ($u, $slug, $rating, $comment, $remove, $files, &$written, &$drop) {
                $review = Review::where('user_id', $u->id)->where('etape_slug', $slug)->first();
                $isNew = ! $review;
                $review ??= new Review;
                $review->user_id = $u->id;
                $review->etape_slug = $slug;
                $review->rating = (int) $rating;
                $review->comment = $comment === '' ? null : $comment;
                $review->save();
                if ($isNew) {
                    $review->wasRecentlyCreated = true;
                }

                foreach ($review->photos()->whereIn('id', $remove)->get() as $p) {
                    $drop[] = $p->path;
                    $p->delete();
                }
                foreach ($files as $f) {
                    $path = PhotoStore::store($f);
                    if (! $path) {
                        throw new \RuntimeException('photo');
                    }
                    $written[] = $path;
                    $ph = new ReviewPhoto(['path' => $path]);
                    $ph->review_id = $review->id;
                    $ph->save();
                }

                return [$review, $isNew];
            });
        } catch (QueryException|\RuntimeException $e) {
            foreach ($written as $p) {
                PhotoStore::delete($p);
            }
            if ($e instanceof \RuntimeException) {
                return Bi::invalid(['photos' => Bi::PHOTO_BAD]);
            }
            throw $e;
        }
        foreach ($drop as $p) {
            PhotoStore::delete($p);
        }

        $review->load(['user:id,name', 'photos']);

        return response()->json([
            'review' => ReviewView::item($review),
            'summary' => ReviewView::summary($slug),
            'stamp' => ['is_new' => $isNew, 'stamped_at' => null],
        ]);
    }
}
