<div align="center">

# Singgah Lah

**Discover the Stories, Places & Flavors of North Sumatra**

Roadbook digital lima persinggahan di Sumatera Utara: Medan, Bukit Lawang, Tanah Karo, Danau Toba, dan Nias.
Kuliner, budaya, cerita lokal, dan tips perjalanan, dalam bahasa Indonesia dan Inggris.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white)
![Tests](https://img.shields.io/badge/tests-30%20feature%20tests-2EA44F)
![Bahasa](https://img.shields.io/badge/bahasa-ID%20%7C%20EN-1E2A5E)

</div>

---

## Tentang

**Singgah Lah** adalah situs wisata, kuliner, dan budaya Sumatera Utara yang disusun seperti *roadbook*: pengunjung menyusuri satu jalan panjang di beranda, singgah di lima etape, lalu mengumpulkan cap paspor lewat misi kecil di tiap etape. Setiap etape punya identitas visualnya sendiri, mengikuti karakter daerahnya.

Proyek ini dibuat untuk mata kuliah **Rekayasa Perangkat Lunak 2**. Desain awalnya berupa prototipe HTML statis, lalu dipindahkan ke **Laravel** supaya akun, ulasan, foto ulasan, dan moderasi tersimpan di basis data dan dikelola oleh server.

<details>
<summary><b>English summary</b></summary>

Singgah Lah is a bilingual (ID/EN) travel, food and culture guide to five stops in North Sumatra, presented as a scrolling roadbook. Each stop has its own visual identity and a small mission that earns a passport stamp. It is a single Laravel 13 app rendered with Blade, with MySQL for accounts, reviews, review photos and admin moderation. It is designed to run on shared hosting without SSH access.

</details>

## Fitur

- **Beranda roadbook:** jalan panjang dengan kendaraan yang mengikuti gulir, lima etape sebagai persinggahan, kalender musim, dan kartu mitos atau fakta.
- **Lima halaman etape** dengan desain, konten, dan interaksi yang berbeda-beda.
- **Dwibahasa Indonesia dan Inggris:** ganti bahasa kapan saja tanpa memuat ulang halaman.
- **Paspor dan misi:** tiap etape punya misi singkat; menyelesaikannya memberi cap paspor.
- **Akun pengguna:** daftar, masuk, keluar, ubah nama, dan ubah kata sandi.
- **Rating dan ulasan per etape:** satu ulasan per pengguna per etape, bisa diubah, dengan hingga 4 foto per ulasan.
- **Moderasi admin:** sembunyikan atau tampilkan ulasan, filter per etape, dan hapus foto yang bermasalah.
- **Halaman galat** yang konsisten dengan desain (403, 404, 419, 429).
- **Kredit foto dan sumber** pada halaman tersendiri.

## Lima etape

| # | Etape | Konsep halaman | Isi utama |
|---|---|---|---|
| 1 | **Medan** | Kartu menu kedai kopi | Menu per waktu makan, misi *pesan tepat waktu*, kamus kedai, tiket masuk |
| 2 | **Bukit Lawang** | Buku catatan lapangan | Cerita jalur hutan, misi *foto dari jarak aman* |
| 3 | **Tanah Karo** | Peta pasar dan label karung | Label karung kuliner, budaya, cakap Karo, misi *belanja ke pasar* |
| 4 | **Danau Toba** | Peta kedalaman yang bisa dikelilingi | Keliling danau, linimasa, lapo, adat dan budaya, lembar ulos, kamus Batak Toba, misi *tebak persinggahan* |
| 5 | **Nias** | Katalog ekspedisi | Gosok lempeng batu, batu setinggi dada, bekal dari pulau, warna dan salam, kapan berlabuh |

## Teknologi

| Lapisan | Pilihan |
|---|---|
| Bahasa dan kerangka | PHP 8.3+, Laravel 13 |
| Tampilan | Blade, CSS dan JavaScript murni (tanpa kerangka JS, tanpa langkah *build*) |
| Basis data | MySQL (produksi dan lokal); SQLite dalam memori untuk tes |
| Sesi dan cache | Berkas (`file`), cocok untuk hosting bersama |
| Gambar | GD untuk memproses ulang foto ulasan |
| Tes | PHPUnit 12 melalui `php artisan test` |
| Gaya kode | Laravel Pint |

Tidak ada Vite, Node, atau paket JS yang dibutuhkan untuk menjalankan situs.

## Mulai cepat (lokal)

**Prasyarat:** PHP 8.3+ (ekstensi `pdo_mysql`, `gd`, `mbstring`), Composer, dan MySQL atau MariaDB. Di Windows, Laragon sudah membawa semuanya.

```bash
# 1. Ambil kode dan pasang pustaka
git clone <url-repo-ini> singgah-lah
cd singgah-lah
composer install

# 2. Siapkan konfigurasi
cp .env.example .env
php artisan key:generate
```

Buka `.env`, lalu atur:

```dotenv
APP_ENV=local
APP_DEBUG=true
DB_DATABASE=singgah_lah
DB_USERNAME=root
DB_PASSWORD=
ADMIN_EMAIL=admin@singgah.lah
ADMIN_PASSWORD=isi-dengan-kata-sandi-kuat   # wajib diganti sebelum seeding
```

```bash
# 3. Buat database kosong, lalu migrasi dan buat akun admin
mysql -u root -e "CREATE DATABASE singgah_lah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed

# 4. Periksa lingkungan, lalu jalankan
php artisan singgah:cek
php artisan serve
```

Buka <http://localhost:8000>. Perintah `php artisan singgah:cek` memeriksa versi PHP, `APP_KEY`, koneksi basis data, tabel dan kolom, folder yang harus bisa ditulis, serta ekstensi yang dibutuhkan, dan sangat membantu saat pendaftaran atau unggah foto gagal.

> **Catatan:** `.env.example` sengaja berisi nilai produksi (`APP_ENV=production`, `APP_DEBUG=false`). Ubah ke `local` dan `true` hanya di mesin lokalmu.

## Konfigurasi

| Variabel | Fungsi |
|---|---|
| `APP_ENV`, `APP_DEBUG` | Di produksi: `production` dan `false`. Pesan galat rinci hanya muncul bila `APP_DEBUG=true`. |
| `APP_URL` | Alamat dasar situs. |
| `DB_*` | Koneksi MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan seterusnya). |
| `SESSION_DRIVER`, `CACHE_STORE` | Dibiarkan `file`. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Dipakai seeder untuk membuat akun admin. Seeder tidak membuat admin bila salah satunya kosong. |

## Akun admin

Peran `admin` tidak bisa diisi lewat formulir pendaftaran. Ada dua cara membuatnya:

- **Lokal:** isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD`, lalu jalankan `php artisan db:seed`.
- **Hosting tanpa SSH:** buat hash lokal dengan `php artisan tinker` (`Hash::make('kata-sandi')`), lalu jalankan `database/dump/admin.example.sql` di phpMyAdmin setelah mengganti `<HASH_BCRYPT>`. Jangan commit berkas yang sudah berisi hash asli.

Halaman moderasi ada di `/admin`. Pengguna biasa yang membukanya mendapat 403.

## Pengujian

```bash
php artisan test
```

Ada 30 tes fitur yang memakai SQLite dalam memori, jadi tidak menyentuh basis datamu. Cakupannya:

- pendaftaran, masuk, keluar, ganti nama, dan ganti kata sandi, termasuk pesan galat dwibahasa;
- pembatas 6 percobaan per menit (percobaan ke-7 mendapat 429);
- ulasan: satu per pengguna per etape, validasi rating dan komentar, batas 4 foto, penolakan berkas yang bukan gambar, paginasi 4 per halaman, serta ulasan tersembunyi;
- moderasi admin dan pembatasan akses;
- skema basis data (kunci unik dan penghapusan berantai);
- judul dan atribut `<body>` tiap halaman, termasuk penjaga terhadap direktif Blade yang salah tulis.

Rapikan gaya kode sebelum commit:

```bash
./vendor/bin/pint
```

## Rute dan API

JavaScript memanggil server lewat `public/js/api.js` (`window.SLAPP`). Semua permintaan membawa token CSRF, dan galat selalu berbentuk JSON `{message, errors}`.

| Metode | Rute | Akses | Fungsi |
|---|---|---|---|
| GET | `/`, `/kredit`, `/akun`, `/etape/{slug}` | Publik | Halaman. `slug`: `medan`, `lawang`, `karo`, `toba`, `nias`. |
| POST | `/register`, `/login` | Tamu, maks. 6 per menit | Daftar dan masuk. |
| POST | `/logout` | Masuk | Keluar. |
| PUT | `/akun`, `/akun/password` | Masuk | Ubah nama dan kata sandi. |
| GET | `/etape/{slug}/reviews?page=` | Publik | Rata-rata, jumlah, daftar ulasan, dan ulasan milikmu. |
| POST | `/etape/{slug}/review` | Masuk, maks. 6 per menit | Kirim atau ubah ulasan (multipart, `photos[]`). |
| GET | `/admin` | Admin | Halaman moderasi (tamu melihat dialog masuk, pengguna biasa 403). |
| GET | `/admin/reviews?etape=&hidden=1` | Admin | Semua ulasan untuk moderasi. |
| PATCH | `/admin/reviews/{id}` | Admin | Sembunyikan atau tampilkan ulasan. |
| DELETE | `/admin/review-photos/{id}` | Admin | Hapus foto ulasan. |

## Struktur proyek

```text
app/
  Console/Commands/PeriksaLingkungan.php   # php artisan singgah:cek
  Http/Controllers/                        # Auth, Account, Etape, Review, Admin/Review
  Http/Middleware/EnsureAdmin.php
  Models/                                  # User, Review, ReviewPhoto
  Support/                                 # Bi (pesan dwibahasa), PhotoStore (GD), ReviewView, SlBoot
config/etapes.php                          # daftar lima etape (validasi slug dan urutan)
database/
  migrations/  seeders/
  dump/schema.sql                          # skema siap impor via phpMyAdmin
  dump/admin.example.sql                   # contoh INSERT admin (tanpa hash asli)
public/
  css/shared.css                           # sistem desain roadbook bersama
  js/{shared,ui,api}.js                    # bahasa, antarmuka akun dan ulasan, klien API
  img/                                     # foto etape
  uploads/reviews/                         # foto ulasan dari pengguna
resources/views/
  index.blade.php  kredit  akun  admin
  etape/{medan,lawang,karo,toba,nias}.blade.php
  errors/{403,404,419,429}.blade.php
tests/Feature/                             # 30 tes fitur
docs/                                      # SRS, rancangan, rencana, catatan perubahan
```

Konten etape ditanam langsung di view Blade, sedangkan data pengguna, ulasan, dan foto ulasan ada di MySQL.

## Keamanan

- Kata sandi di-*hash* dengan bcrypt, dan kolom `role` tidak bisa diisi massal.
- Semua permintaan yang mengubah data memakai token CSRF, dan sesi diganti setelah masuk atau mengganti kata sandi.
- Gagal masuk selalu memberi pesan generik, tanpa membocorkan apakah email terdaftar.
- Masuk, daftar, dan kirim ulasan dibatasi 6 percobaan per menit.
- Foto ulasan diverifikasi dari isi berkas (JPG, PNG, atau WebP, maks. 2 MB), diproses ulang dengan GD hingga sisi terpanjang 1000 px, metadata EXIF dibuang, dan disimpan dengan nama acak.
- `public/uploads/` memakai `.htaccess` yang menolak eksekusi skrip.
- Teks dari pengguna ditampilkan sebagai teks, bukan HTML.
- Di produksi (`APP_DEBUG=false`), galat server tidak membocorkan detail.

## Deploy ke hosting tanpa SSH (contoh: InfinityFree)

Ringkasan langkahnya; rincian lengkap ada di [`docs/rencana-persiapan-produksi.md`](docs/rencana-persiapan-produksi.md).

1. Di komputermu: `composer install --no-dev --optimize-autoloader`.
2. Buat basis data MySQL di panel hosting, lalu impor `database/dump/schema.sql` lewat phpMyAdmin.
3. Buat akun admin dengan `database/dump/admin.example.sql` (lihat bagian *Akun admin*).
4. Salin `.env.example` menjadi `.env`, isi `APP_KEY` (hasil `php artisan key:generate --show`), `APP_URL`, dan kredensial basis data dari panel hosting. Biarkan `APP_ENV=production` dan `APP_DEBUG=false`.
5. Unggah seluruh proyek (termasuk `vendor/`) ke `htdocs`. Berkas `.htaccess` di akar proyek mengarahkan semua permintaan ke `public/` dan menutup akses ke `app/`, `storage/`, `vendor/`, `.env`, dan sejenisnya.
6. Buka situsnya, lalu cek pendaftaran, ulasan, dan unggah foto. Bila perubahan tampilan tidak muncul, kosongkan **isi** `storage/framework/views/` (foldernya jangan dihapus).
7. Hapus semua berkas diagnosis sementara dari server setelah selesai.

## Dokumentasi

| Berkas | Isi |
|---|---|
| [`docs/srs-final.md`](docs/srs-final.md) | Spesifikasi kebutuhan perangkat lunak |
| [`docs/rencana-persiapan-produksi.md`](docs/rencana-persiapan-produksi.md) | Rencana persiapan produksi per fase |
| [`docs/catatan-perubahan.md`](docs/catatan-perubahan.md) | Catatan perubahan dan perbaikan |
| [`docs/daftar-foto.md`](docs/daftar-foto.md) | Nama berkas foto dan cara mengganti dengan menimpa file |
| [`docs/arsip/`](docs/arsip) | Rancangan dan rencana migrasi terdahulu |

## Berkontribusi

1. Buat cabang dari `main`: `git switch -c fitur/nama-singkat`.
2. Satu cabang untuk satu perubahan yang terarah. Hindari menulis ulang berkas besar bersama (`public/js/*.js`, `public/css/shared.css`, view etape) bila tidak perlu.
3. Jalankan `php artisan test` dan `./vendor/bin/pint` sebelum commit.
4. Tulis pesan commit yang menjelaskan *mengapa*, lalu buka Pull Request.
5. Untuk perubahan tampilan, sertakan tangkapan layar sebelum dan sesudah pada lebar 1440 px dan 390 px.

Perubahan berupa patch dapat dipasang dengan `git apply nama.patch` (cek dulu dengan `git apply --check`).

## Catatan konten dan kredit

- Konten disusun dari riset berbantuan AI dan sumber terbuka. Harga, jam buka, dan status halal dapat berubah, jadi cek ulang sebelum berangkat.
- Bagian budaya dan adat ditulis dengan hati-hati dan tidak menjadikan simbol sakral sebagai hiasan.
- Sumber foto dan referensi dicantumkan di halaman **Kredit** (`/kredit`).

## Lisensi

Proyek tugas kuliah. Kode dan teks dikelola oleh tim penyusun; foto dan kutipan tetap milik pemegang hak masing-masing sebagaimana tercantum di halaman Kredit. Tambahkan berkas `LICENSE` bila repositori ini akan dipakai ulang oleh pihak lain.
