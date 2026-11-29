<?php

namespace Tests\Feature;

use App\Support\SlBoot;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScaffoldTest extends TestCase
{
    public function test_semua_nama_rute_k2_terdaftar(): void
    {
        $nama = [
            'home', 'etape', 'kredit', 'akun', 'admin', 'galat',
            'register', 'login', 'logout', 'account.update', 'account.password',
            'reviews.index', 'reviews.store',
            'admin.reviews', 'admin.reviews.toggle', 'admin.photos.destroy',
        ];

        foreach ($nama as $n) {
            $this->assertTrue(Route::has($n), "Rute '$n' belum terdaftar");
        }
    }

    public function test_sl_boot_berbentuk_k3(): void
    {
        $boot = SlBoot::build('medan');

        $this->assertSame(['user', 'mine', 'photos', 'routes'], array_keys($boot));
        $this->assertNull($boot['user']);
        $this->assertNull($boot['mine']);
        $this->assertTrue($boot['photos']);
        $this->assertSame('/', $boot['routes']['home']);
        $this->assertSame('/galat/403', $boot['routes']['galat403']);
        $this->assertSame('/etape/medan', $boot['routes']['etape']['medan']);
        $this->assertSame(
            ['medan', 'lawang', 'karo', 'toba', 'nias'],
            array_keys($boot['routes']['etape'])
        );
    }

    public function test_slug_etape_tidak_valid_menghasilkan_404(): void
    {
        $this->get('/etape/surabaya')->assertNotFound();
    }

    public function test_halaman_galat_memakai_status_http_sesuai(): void
    {
        foreach ([403, 404, 419, 429] as $kode) {
            $this->get("/galat/$kode")->assertStatus($kode);
        }
        $this->get('/galat/500')->assertNotFound();
    }
}
