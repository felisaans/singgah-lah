<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * F0-F2: halaman statis (beranda, kredit, lima etape) tampil dan memuat SL_BOOT.
 */
class PagesTest extends TestCase
{
    public function test_beranda_dan_kredit_tampil(): void
    {
        foreach (['/', '/kredit'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('window.SL_BOOT', false)
                ->assertSee('csrf-token', false)
                ->assertSee('css/shared.css', false);
        }
    }

    public function test_lima_halaman_etape_tampil_dengan_body_yang_benar(): void
    {
        foreach (['medan', 'lawang', 'karo', 'toba', 'nias'] as $slug) {
            $this->get("/etape/$slug")
                ->assertOk()
                ->assertSee('data-etape="'.$slug.'"', false)
                ->assertSee('window.SL_BOOT', false);
        }
    }

    public function test_tautan_html_lama_tidak_tersisa(): void
    {
        foreach (['/', '/etape/medan', '/etape/toba'] as $path) {
            $html = $this->get($path)->getContent();
            $this->assertStringNotContainsString('index.html', $html);
            $this->assertStringNotContainsString('medan.html', $html);
        }
    }
}
