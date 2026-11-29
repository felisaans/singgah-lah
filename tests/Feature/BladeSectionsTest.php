<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Penjaga bug "@endsection menempel pada teks": Blade hanya mengenali direktif bila tidak
 * didahului huruf/angka (aturan \B@). `@section('title')Teks@endsection` membuat seksi
 * menggantung, <title> memuat "@endsection", dan buffer output bocor (tes berstatus risky).
 */
class BladeSectionsTest extends TestCase
{
    public function test_judul_dan_deskripsi_tiap_halaman_benar_dan_tanpa_direktif_mentah(): void
    {
        $halaman = [
            '/' => 'Singgah Lah · Sumatera Utara',
            '/kredit' => 'Singgah Lah · Kredit',
            '/akun' => 'Singgah Lah · Akunku',
            '/admin' => 'Singgah Lah · Moderasi',
            '/etape/medan' => 'Singgah Lah · Medan',
            '/etape/lawang' => 'Singgah Lah · Bukit Lawang',
            '/etape/karo' => 'Singgah Lah · Tanah Karo',
            '/etape/toba' => 'Singgah Lah · Danau Toba',
            '/etape/nias' => 'Singgah Lah · Nias',
        ];

        foreach ($halaman as $path => $judul) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertStringContainsString("<title>$judul</title>", $html, "Judul salah di $path");
            foreach (['@endsection', '@section', '@push', '@endpush', '@yield', '@stack'] as $mentah) {
                $this->assertStringNotContainsString($mentah, $html, "$mentah tercetak mentah di $path");
            }
        }
    }

    public function test_setiap_etape_punya_judul_sendiri(): void
    {
        $judul = [];
        foreach (['medan', 'lawang', 'karo', 'toba', 'nias'] as $slug) {
            preg_match('#<title>(.*?)</title>#s', $this->get("/etape/$slug")->getContent(), $m);
            $judul[] = $m[1] ?? '';
        }

        $this->assertCount(5, array_unique($judul), 'Judul etape harus berbeda satu sama lain.');
    }

    public function test_halaman_galat_memakai_judul_dan_atribut_body_yang_benar(): void
    {
        $galat = [
            403 => 'Akses ditolak',
            404 => 'Halaman tidak ditemukan',
            419 => 'Sesi kedaluwarsa',
            429 => 'Terlalu banyak percobaan',
        ];

        foreach ($galat as $kode => $teks) {
            $html = $this->get("/galat/$kode")->assertStatus($kode)->getContent();

            $this->assertStringContainsString("<title>Singgah Lah · $teks</title>", $html, "Judul $kode");
            $this->assertStringContainsString('data-page="galat"', $html);
            $this->assertStringContainsString('data-kode="'.$kode.'"', $html);
            $this->assertStringNotContainsString('@endsection', $html);
        }
    }

    public function test_atribut_body_halaman_etape_dan_akun_terpasang(): void
    {
        $this->get('/etape/medan')->assertSee('data-etape="medan"', false)->assertSee('data-t="sarapan"', false);
        $this->get('/etape/lawang')->assertSee('data-etape="lawang"', false)->assertSee('data-mode="siang"', false);
        $this->get('/akun')->assertSee('data-page="akun"', false);
        $this->get('/admin')->assertSee('data-page="admin"', false);
        $this->get('/kredit')->assertSee('data-page="kredit"', false);
    }

    public function test_tidak_ada_direktif_blade_yang_menempel_pada_teks_di_kode_sumber(): void
    {
        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));

        foreach ($iter as $berkas) {
            if (! str_ends_with($berkas->getFilename(), '.blade.php')) {
                continue;
            }
            $isi = preg_replace('/@verbatim.*?@endverbatim/s', '', file_get_contents($berkas->getPathname()));

            $this->assertSame(
                0,
                preg_match('/[\p{L}\p{N}_]@(?:end\w+|section|push|prepend|stop|show|yield|stack)\b/u', $isi, $m),
                $berkas->getFilename().' memuat direktif yang menempel pada teks: '.($m[0] ?? '')
            );
        }
    }
}
