# Singgah Lah (versi Laravel)

Situs "Singgah Lah: Discover the Stories, Places & Flavors of North Sumatra"
untuk mata kuliah Rekayasa Perangkat Lunak 2. Proyek ini memindahkan desain HTML awal
ke Laravel. Akun dan ulasan nantinya disimpan di database, bukan lagi di `localStorage`.

> **Status sekarang:** Backend B0 (kerangka) dan Frontend F0 sampai F2 (halaman statis) sudah ditulis.
> Beranda, lima halaman etape, dan Kredit sekarang tampil sesuai desain.
> Akun, ulasan, dan moderasi **belum jalan di server** (menunggu backend B2 sampai B5 dan Frontend F3).
> Semuanya belum diuji di komputer; lihat langkah uji di bawah.

## Yang dibutuhkan

- **PHP 8.3 atau lebih baru** (cek: `php -v`)
- **Composer** (cek: `composer -V`)
- VS Code (atau editor lain)

Di Windows, paling mudah memakai **Laragon**: PHP dan Composer sudah ikut terpasang.

## Cara menjalankan

1. Ekstrak ZIP, lalu buka foldernya di VS Code (File > Open Folder).
2. Buka terminal di VS Code (Terminal > New Terminal).
3. Pasang pustaka Laravel (folder `vendor` memang tidak disertakan):

   ```bash
   composer install
   ```

4. Buat kunci aplikasi (hanya sekali):

   ```bash
   php artisan key:generate
   ```

5. Periksa bahwa semua rute terdaftar:

   ```bash
   php artisan route:list --except-vendor
   ```

6. Jalankan tes otomatis. Semua harus hijau (PASS):

   ```bash
   php artisan test
   ```

7. Jalankan server:

   ```bash
   php artisan serve
   ```

   Buka `http://localhost:8000/` (beranda), lalu klik salah satu etape. Halaman
   `/kredit` dan `/etape/medan` (juga lawang, karo, toba, nias) harus tampil sesuai desain.
   `/galat/404` dan `/galat/403` menampilkan halaman galat bawaan Laravel.

Kalau ada pesan galat di langkah mana pun, salin pesannya apa adanya dan tanyakan ke Claude.

## Tentang berkas `.env`

`.env` dan `.env.example` **tidak berisi kata sandi atau data rahasia**. `APP_KEY` sengaja
kosong dan dibuat di langkah 4. Pada tahap berikutnya, kata sandi admin akan diisi sendiri
di `.env` pada komputermu. Jangan pernah mengunggah `.env` ke GitHub (sudah diabaikan oleh `.gitignore`).
Untuk hosting, ubah `APP_DEBUG` menjadi `false`.

## Menyimpan pekerjaan dengan Git (disarankan)

```bash
git init
git add .
git commit -m "Kerangka Laravel B0"
git switch -c backend
```

Pembagian cabang: backend bekerja di cabang `backend`, frontend di cabangnya sendiri.

## Yang sudah dibuat di Frontend (F0 sampai F2)

| Berkas | Fungsi |
|---|---|
| `resources/views/layouts/app.blade.php` | Kerangka halaman: meta CSRF, `SL_BOOT`, skrip |
| `resources/views/index.blade.php`, `kredit.blade.php` | Beranda dan Kredit |
| `resources/views/etape/{medan,lawang,karo,toba,nias}.blade.php` | Lima halaman etape |
| `public/css/shared.css` | Gaya bersama, **identik** dengan desain awal |
| `public/js/shared.js`, `public/js/ui.js` | Sama dengan desain awal, hanya tautan halaman diganti ke rute Laravel |
| `public/img/` | gambar situs |
| `tests/Feature/PagesTest.php` | Tes halaman tampil dan memuat `SL_BOOT` |

Catatan: sampai F3, akun dan ulasan masih disimpan di peramban (server tiruan), bukan di database.
Gambar dipanggil lewat `/img/...` sehingga situs harus berjalan dari akar domain (bukan subfolder).

## Isi proyek yang sudah dibuat di B0

| Berkas | Fungsi |
|---|---|
| `routes/web.php` | Seluruh nama rute sesuai Kontrak K2 (kontroler masih stub, membalas 501) |
| `config/etapes.php` | Lima etape: medan, lawang, karo, toba, nias |
| `app/Support/SlBoot.php` | Data awal `SL_BOOT` untuk halaman (Kontrak K3, versi stub) |
| `app/Http/Controllers/*` | Kerangka kontroler: Etape, Auth, Account, Review, Admin/Review |
| `tests/Feature/ScaffoldTest.php` | Tes rute, bentuk `SL_BOOT`, dan halaman galat |
| `docs/` | Lima dokumen rancangan dan instruksi migrasi (SRS, rancangan backend, rencana migrasi) |

## Belum dikerjakan

| Tahap | Isi |
|---|---|
| **B1** | Memilih dan menguji hosting dan basis data (MySQL atau lainnya), cek ekstensi GD |
| **B2** | Migrasi tabel `users`, `reviews`, `review_photos`, model, seeder (admin dari `.env`, ulasan contoh). Perlu persetujuan kolom `is_sample` |
| **B3** | Daftar, masuk, keluar, ubah nama dan kata sandi, middleware admin, `SlBoot` asli |
| **B4** | Ulasan dan unggah foto |
| **B5** | Moderasi admin dan galat JSON sesuai K5 |
| **B6** | Uji kontrak dan keamanan lengkap |
| **B7 dan B8** | Integrasi dengan frontend, rilis online, sinkronisasi dokumen |
| **Frontend F3** | `api.js` yang menyambung ke server nyata (menunggu backend M1) |
| **Frontend F4** | Halaman `akun`, `admin`, `errors/403,404,419,429` (selesai) |
| **Frontend F5 dan F6** | Uji paritas penuh setelah cabang digabung, lalu di alamat online |

Berkas bawaan `database/migrations/..._create_users_table.php` masih milik Laravel dan akan
ditulis ulang di B2. Jangan menjalankan `php artisan migrate` dulu.

## Siapa memegang berkas apa (Kontrak K1)

- **Backend:** `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`, `composer.json`, `.env*`, `public/index.php`, `public/uploads/`
- **Frontend:** `resources/views/**`, `public/css/`, `public/js/`, `public/img/`

Jangan mengubah berkas milik pihak lain tanpa kesepakatan.
