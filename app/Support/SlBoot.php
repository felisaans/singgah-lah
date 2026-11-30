<?php

namespace App\Support;

/**
 * Data awal yang disematkan ke setiap halaman sebagai window.SL_BOOT (Kontrak K3).
 *
 * user = {id,name,email,role} atau null; mine = ulasan milik pengguna di etape ini (termasuk yang tersembunyi) atau null;
 * photos = true bila ekstensi GD tersedia (unggah foto ulasan aktif).
 */
class SlBoot
{
    public static function build(?string $etapeSlug): array
    {
        $etape = [];
        foreach (array_keys(config('etapes')) as $slug) {
            $etape[$slug] = route('etape', ['slug' => $slug], false);
        }

        $user = auth()->user();

        return [
            'user' => $user ? Bi::user($user) : null,
            'mine' => $etapeSlug ? ReviewView::mine($user?->id, $etapeSlug) : null,
            'photos' => PhotoStore::available(),
            'routes' => [
                'home' => route('home', [], false),
                'akun' => route('akun', [], false),
                'admin' => route('admin', [], false),
                'kredit' => route('kredit', [], false),
                'galat403' => route('galat', ['kode' => 403], false),
                'etape' => $etape,
            ],
        ];
    }
}
