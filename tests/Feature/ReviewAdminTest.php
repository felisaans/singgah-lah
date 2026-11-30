<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ReviewAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (glob(public_path('uploads/reviews/*.jpg')) ?: [] as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function user(string $email = 'a@x.id', string $role = 'user'): User
    {
        $u = User::create(['name' => 'Pengguna', 'email' => $email, 'password' => 'rahasia123']);
        if ($role !== 'user') {
            $u->forceFill(['role' => $role])->save();
        }

        return $u;
    }

    private function send(User $u, string $slug, array $data)
    {
        return $this->actingAs($u)->post("/etape/$slug/review", $data, ['Accept' => 'application/json']);
    }

    public function test_tamu_tidak_bisa_kirim_dan_admin_403(): void
    {
        $this->post('/etape/toba/review', ['rating' => 5], ['Accept' => 'application/json'])->assertStatus(401);
        $this->send($this->user('ad@x.id', 'admin'), 'toba', ['rating' => 5])->assertStatus(403);
        $this->send($this->user(), 'tidak-ada', ['rating' => 5])->assertStatus(404);
    }

    public function test_kirim_lalu_ubah_tetap_satu_ulasan_dan_rata_rata_benar(): void
    {
        $a = $this->user('a@x.id');
        $b = $this->user('b@x.id');
        $r = $this->send($a, 'toba', ['rating' => 5, 'comment' => 'Bagus'])->assertOk();
        $this->assertTrue($r->json('stamp.is_new'));
        $r = $this->send($a, 'toba', ['rating' => 3, 'comment' => 'Biasa'])->assertOk();
        $this->assertFalse($r->json('stamp.is_new'));
        $this->send($b, 'toba', ['rating' => 4])->assertOk();

        $this->assertSame(2, Review::count());
        $this->assertEquals(3.5, $r = $this->getJson('/etape/toba/reviews')->json('average'));
        $this->getJson('/etape/toba/reviews')->assertJsonPath('count', 2)->assertJsonPath('has_more', false);
    }

    public function test_validasi_rating_komentar_dan_foto(): void
    {
        $u = $this->user();
        $this->send($u, 'toba', ['rating' => 9])->assertStatus(422)->assertJsonStructure(['errors' => ['rating']]);
        $this->send($u, 'toba', ['rating' => 5, 'comment' => str_repeat('a', 1001)])->assertStatus(422)->assertJsonStructure(['errors' => ['comment']]);
        $lima = array_map(fn ($i) => UploadedFile::fake()->image("f$i.jpg", 300, 200), range(1, 5));
        $this->send($u, 'toba', ['rating' => 5, 'photos' => $lima])->assertStatus(422)->assertJsonStructure(['errors' => ['photos']]);
        $palsu = UploadedFile::fake()->create('x.jpg', 20, 'image/jpeg'); // bukan gambar sungguhan
        $this->send($u, 'toba', ['rating' => 5, 'photos' => [$palsu]])->assertStatus(422)->assertJsonStructure(['errors' => ['photos']]);
        $php = UploadedFile::fake()->create('shell.php', 5, 'application/x-php');
        $this->send($u, 'toba', ['rating' => 5, 'photos' => [$php]])->assertStatus(422);
        $this->assertSame(0, Review::count());
    }

    public function test_foto_diproses_dan_bisa_dihapus_saat_ubah(): void
    {
        $u = $this->user();
        $r = $this->send($u, 'nias', ['rating' => 5, 'photos' => [UploadedFile::fake()->image('a.png', 2400, 1200), UploadedFile::fake()->image('b.jpg', 300, 300)]])->assertOk();
        $paths = array_column($r->json('review.photos'), 'path');
        $this->assertCount(2, $paths);
        foreach ($paths as $p) {
            $this->assertStringStartsWith('/uploads/reviews/', $p);
            $this->assertFileExists(public_path(ltrim($p, '/')));
        }
        $this->assertLessThanOrEqual(1000, getimagesize(public_path(ltrim($paths[0], '/')))[0]);

        $id = $r->json('review.photos.0.id');
        $r2 = $this->send($u, 'nias', ['rating' => 4, 'remove_photos' => [$id]])->assertOk();
        $this->assertCount(1, $r2->json('review.photos'));
        $this->assertFileDoesNotExist(public_path(ltrim($paths[0], '/')));
    }

    public function test_tersembunyi_tidak_tampil_publik_tetapi_pemilik_masih_melihat(): void
    {
        $a = $this->user('a@x.id');
        $this->send($a, 'karo', ['rating' => 5])->assertOk();
        $this->send($this->user('b@x.id'), 'karo', ['rating' => 1])->assertOk();
        $admin = $this->user('ad@x.id', 'admin');
        $id = Review::where('user_id', $a->id)->value('id');
        $this->actingAs($admin)->patchJson("/admin/reviews/$id")->assertOk()->assertJsonPath('is_hidden', true);

        auth()->logout();
        $pub = $this->getJson('/etape/karo/reviews')->assertOk();
        $this->assertSame(1, $pub->json('count'));
        $this->assertEquals(1, $pub->json('average'));
        $this->assertNull($pub->json('mine'));

        $own = $this->actingAs($a)->getJson('/etape/karo/reviews');
        $this->assertSame(1, $own->json('count'));
        $this->assertTrue($own->json('mine.is_hidden'));
    }

    public function test_paginasi_empat_per_halaman(): void
    {
        foreach (range(1, 5) as $i) {
            $this->send($this->user("u$i@x.id"), 'medan', ['rating' => 5])->assertOk();
        }
        auth()->logout();
        $p1 = $this->getJson('/etape/medan/reviews')->assertOk();
        $this->assertCount(4, $p1->json('items'));
        $this->assertTrue($p1->json('has_more'));
        $this->assertCount(1, $this->getJson('/etape/medan/reviews?page=2')->json('items'));
    }

    public function test_moderasi_hanya_admin(): void
    {
        $u = $this->user();
        $this->getJson('/admin/reviews')->assertStatus(401);
        $this->actingAs($u)->getJson('/admin/reviews')->assertStatus(403);
        $this->actingAs($u)->patchJson('/admin/reviews/1')->assertStatus(403);

        $this->send($u, 'lawang', ['rating' => 5, 'photos' => [UploadedFile::fake()->image('a.jpg', 200, 200)]])->assertOk();
        $admin = $this->user('ad@x.id', 'admin');
        $this->actingAs($admin)->getJson('/admin/reviews?etape=lawang')->assertOk()->assertJsonCount(1);
        $this->actingAs($admin)->getJson('/admin/reviews?hidden=1')->assertOk()->assertJsonCount(0);
        $photo = ReviewPhoto::first();
        $file = public_path(ltrim($photo->path, '/'));
        $this->assertFileExists($file);
        $this->actingAs($admin)->deleteJson("/admin/review-photos/{$photo->id}")->assertOk();
        $this->assertFileDoesNotExist($file);
        $this->actingAs($admin)->patchJson('/admin/reviews/9999')->assertStatus(404);
    }

    public function test_halaman_admin_dan_akun_serta_halaman_galat(): void
    {
        $this->get('/admin')->assertOk();
        $this->get('/akun')->assertOk();
        $this->actingAs($this->user())->get('/admin')->assertStatus(403);
        $this->actingAs($this->user('ad@x.id', 'admin'))->get('/admin')->assertOk();
        foreach ([403, 404, 419, 429] as $k) {
            $this->get("/galat/$k")->assertStatus($k)->assertSee('data-kode="'.$k.'"', false);
        }
        $this->get('/etape/tidak-ada')->assertStatus(404);
    }
}
