<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'a@x.id'): User
    {
        return User::create(['name' => 'A', 'email' => $email, 'password' => 'rahasia123']);
    }

    private function review(User $u, string $slug = 'medan'): Review
    {
        $r = new Review(['rating' => 5, 'comment' => 'x']);
        $r->user_id = $u->id;
        $r->etape_slug = $slug;
        $r->save();

        return $r;
    }

    public function test_role_tidak_bisa_diisi_massal_dan_default_user(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'x', 'role' => 'admin']);
        $this->assertSame('user', $u->fresh()->role);
    }

    public function test_satu_ulasan_per_pengguna_per_etape(): void
    {
        $u = $this->user();
        $this->review($u);
        $this->review($u, 'toba');
        $this->expectException(QueryException::class);
        $this->review($u);
    }

    public function test_hapus_pengguna_menghapus_ulasan_dan_foto(): void
    {
        $u = $this->user();
        $r = $this->review($u);
        $p = new ReviewPhoto(['path' => 'a.jpg']);
        $p->review_id = $r->id;
        $p->save();

        $u->delete();

        $this->assertSame(0, Review::count());
        $this->assertSame(0, ReviewPhoto::count());
    }
}
