<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAccountTest extends TestCase
{
    use RefreshDatabase;

    private function reg(array $o = []): array
    {
        return $o + ['name' => 'Rina', 'email' => 'rina@x.id', 'password' => 'rahasia123'];
    }

    public function test_daftar_berhasil_selalu_role_user_dan_mengembalikan_csrf(): void
    {
        $res = $this->postJson('/register', $this->reg(['role' => 'admin']))->assertOk()
            ->assertJsonPath('user.role', 'user')->assertJsonStructure(['user' => ['id', 'name', 'email', 'role'], 'csrf']);
        $this->assertAuthenticated();
        $this->assertSame('user', User::first()->role);
        $this->assertSame('rina@x.id', $res->json('user.email'));
    }

    public function test_daftar_galat_validasi_dwibahasa(): void
    {
        $res = $this->postJson('/register', ['name' => 'R', 'email' => 'salah', 'password' => '123'])->assertStatus(422);
        $this->assertSame(['Nama 2 sampai 50 karakter.', 'Name must be 2 to 50 characters.'], $res->json('errors.name'));
        $this->assertSame(['Format email tidak valid.', 'Invalid email format.'], $res->json('errors.email'));
        $this->assertSame(['Kata sandi minimal 8 karakter.', 'Password must be at least 8 characters.'], $res->json('errors.password'));
    }

    public function test_email_ganda_ditolak_tanpa_membedakan_huruf_besar(): void
    {
        $this->postJson('/register', $this->reg())->assertOk();
        auth()->logout();
        $res = $this->postJson('/register', $this->reg(['email' => 'RINA@x.id']))->assertStatus(422);
        $this->assertSame(['Email sudah terdaftar.', 'Email is already registered.'], $res->json('errors.email'));
    }

    public function test_masuk_berhasil_dan_gagal_selalu_pesan_generik(): void
    {
        User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'rahasia123']);
        $this->postJson('/login', ['email' => 'a@x.id', 'password' => 'salah-salah'])->assertStatus(422)->assertJsonPath('message', 'generic');
        $this->postJson('/login', ['email' => 'tak@ada.id', 'password' => 'rahasia123'])->assertStatus(422)->assertJsonPath('message', 'generic');
        $this->postJson('/login', ['email' => 'A@x.id', 'password' => 'rahasia123'])->assertOk()->assertJsonPath('user.name', 'A');
    }

    public function test_percobaan_masuk_ke_7_adalah_429(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/login', ['email' => 'a@x.id', 'password' => 'x'])->assertStatus(422);
        }
        $this->postJson('/login', ['email' => 'a@x.id', 'password' => 'x'])->assertStatus(429);
    }

    public function test_keluar_dan_akun_butuh_masuk(): void
    {
        $this->putJson('/akun', ['name' => 'Baru'])->assertStatus(401);
        $u = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'rahasia123']);
        $this->actingAs($u)->postJson('/logout')->assertOk()->assertJsonStructure(['csrf']);
        $this->assertGuest();
    }

    public function test_ganti_nama_dan_kata_sandi(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'rahasia123']);
        $this->actingAs($u);
        $this->putJson('/akun', ['name' => 'X'])->assertStatus(422)->assertJsonStructure(['errors' => ['name']]);
        $this->putJson('/akun', ['name' => 'Nama Baru'])->assertOk()->assertJsonPath('user.name', 'Nama Baru');

        $r = $this->putJson('/akun/password', ['old' => 'salah', 'password' => 'baru-baru-1'])->assertStatus(422);
        $this->assertSame(['Kata sandi lama salah.', 'Current password is incorrect.'], $r->json('errors.old'));
        $r = $this->putJson('/akun/password', ['old' => 'rahasia123', 'password' => 'pendek'])->assertStatus(422);
        $this->assertSame(['Kata sandi baru minimal 8 karakter.', 'New password must be at least 8 characters.'], $r->json('errors.password'));
        $this->putJson('/akun/password', ['old' => 'rahasia123', 'password' => 'baru-baru-1'])->assertOk();
        $this->assertTrue(Hash::check('baru-baru-1', $u->fresh()->password));
    }
}
