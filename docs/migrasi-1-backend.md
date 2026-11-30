# Migrasi Singgah Lah ke Laravel — Sesi 1: BACKEND (instruksi kerja untuk Claude)

> Dokumen ini untuk **sesi AI Backend**. Sesi lain (Frontend) dipegang rekan setim pengguna dengan dokumen terpisah. Baca seluruhnya sebelum bertindak, lalu kerjakan fase demi fase.
> Dasar: pemeriksaan zip prototipe `singgah-lah-html-prototype-latest.zip`, `srs-final.md` (v0.4), dan `rancangan-backend-final.md` (revisi 3).
> Status: rencana, belum dijalankan.

## 0. Peran, tujuan, dan aturan main

**Peranmu:** membangun **sisi server** Laravel: kerangka proyek, basis data, autentikasi, endpoint ulasan dan admin, pemrosesan foto, keamanan, pengujian kontrak, hosting dan rilis online. Tampilan (Blade, CSS, JS) dikerjakan sesi Frontend; jangan menyentuhnya.

**Tujuan produk:** hasil akhir **persis seperti prototipe** (tampilan, animasi, teks, perilaku). Bagianmu memastikan data, akun, dan ulasan berperilaku sama seperti server tiruan di prototipe (`app.js`, objek `SLAPP`), hanya tersimpan di server.

**Ketentuan dosen:** hanya **Laravel** yang wajib. **Basis data dan hosting bebas dipilih**, yang penting situs **berjalan online**. MySQL dan InfinityFree hanyalah kandidat, bukan keharusan. Pilihan ditetapkan di Fase B1 bersama pengguna.

**Aturan main:**

1. Patuhi **Kontrak Antarsesi** (bagian 1). Kontrak adalah satu-satunya titik temu dengan sesi Frontend.
2. **Jangan menyentuh berkas milik Frontend** (K1): `resources/views/**`, `public/css`, `public/js`, `public/img`. Bila butuh perubahan di sana, sampaikan ke pengguna.
3. Tiru perilaku prototipe, jangan berinovasi. Pesan galat dan data contoh disalin persis dari `app.js`.
4. **Baca hanya yang diperlukan** dari zip prototipe: `app.js` (seluruh berkas, 13 KB, sumber perilaku server tiruan). Jangan membaca HTML besar; itu urusan Frontend.
5. **Jangan menebak.** Bila ada yang kurang, tanyakan satu pertanyaan singkat, lalu lanjut.
6. Jangan lanjut sebelum uji penerimaan fase lulus. Jangan menyatakan sesuatu lulus tanpa menjalankan ujinya; katakan apa yang belum diuji.
7. Balas dalam bahasa Indonesia.

---

# 1. Kontrak

## KONTRAK ANTARSESI v1 (identik di kedua berkas; jangan diubah sepihak)

Dua sesi AI mengerjakan proyek yang sama di satu repositori: **sesi Backend** dan **sesi Frontend**. Keduanya tidak saling melihat. Satu-satunya titik temu adalah kontrak ini. Bila kontrak perlu diubah, **berhenti, jelaskan alasannya ke pengguna**, dan minta pengguna menyampaikannya ke sesi lain. Setelah disetujui, ubah di kedua berkas (naikkan versi menjadi v2).

### K1. Kepemilikan berkas (tidak boleh saling menimpa)

| Pemilik | Berkas dan folder |
|---|---|
| **Backend** | `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`, `composer.json`, `.env*`, `public/index.php`, `public/.htaccess`, `public/uploads/` |
| **Frontend** | `resources/views/**` (termasuk `layouts/app.blade.php` dan `errors/*`), `public/css/`, `public/js/`, `public/img/` |

Bila sesi perlu mengubah berkas milik sesi lain, **jangan ubah**; sampaikan kebutuhannya ke pengguna. Setiap sesi membuat commit kecil di cabang miliknya sendiri; pengguna yang menggabungkan.

### K2. Rute (nama, metode, path)

Frontend memakai **nama rute** di Blade (`route('etape', 'medan')`); backend mendefinisikan di `routes/web.php`. Semua rute di `web.php` (sesi + CSRF).

| Nama | Metode | Path | Akses |
|---|---|---|---|
| `home` | GET | `/` | Publik |
| `etape` | GET | `/etape/{slug}` | Publik; `slug` hanya `medan`, `lawang`, `karo`, `toba`, `nias`, selain itu 404 |
| `kredit` | GET | `/kredit` | Publik |
| `akun` | GET | `/akun` | Publik (cangkang) |
| `admin` | GET | `/admin` | Publik (cangkang); pengguna login non-admin mendapat view 403 |
| `galat` | GET | `/galat/{kode}` | Publik; `kode` hanya `403`, `404`, `419`, `429`; menampilkan view galat dengan status HTTP sesuai |
| `register` | POST | `/register` | Tamu, throttle |
| `login` | POST | `/login` | Tamu, throttle |
| `logout` | POST | `/logout` | Login |
| `account.update` | PUT | `/akun` | Login |
| `account.password` | PUT | `/akun/password` | Login |
| `reviews.index` | GET | `/etape/{slug}/reviews` | Publik |
| `reviews.store` | POST | `/etape/{slug}/review` | Login (bukan admin), throttle |
| `admin.reviews` | GET | `/admin/reviews` | Admin |
| `admin.reviews.toggle` | PATCH | `/admin/reviews/{id}` | Admin |
| `admin.photos.destroy` | DELETE | `/admin/review-photos/{id}` | Admin |

`GET /login` dan `GET /register` mengalihkan ke `home` (prototipe tidak punya halaman masuk/daftar terpisah; hanya dialog). Tidak ada rute paspor, rantang, atau konten etape. Tidak ada `/admin/users`.

### K3. `SL_BOOT` (data awal di setiap halaman)

Backend menyediakan kelas `App\Support\SlBoot` dengan metode `build(?string $etapeSlug): array`. Frontend memanggilnya di `layouts/app.blade.php`, **sebelum** `api.js`:

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>window.SL_BOOT = @json(\App\Support\SlBoot::build($etape ?? null));</script>
```

Bentuk hasil:

```json
{
  "user": { "id": 1, "name": "Nama", "email": "a@b.c", "role": "user" },
  "mine": null,
  "photos": true,
  "routes": {
    "home": "/", "akun": "/akun", "admin": "/admin", "kredit": "/kredit", "galat403": "/galat/403",
    "etape": { "medan": "/etape/medan", "lawang": "/etape/lawang", "karo": "/etape/karo", "toba": "/etape/toba", "nias": "/etape/nias" }
  }
}
```

- `user`: `null` bila tamu.
- `mine`: objek **Review** milik pengguna untuk etape yang sedang dibuka (termasuk bila tersembunyi), atau `null` (tamu, belum punya ulasan, atau halaman non-etape).
- `photos`: `true` bila ekstensi GD tersedia; `false` menonaktifkan pengunggah foto di UI.
- `routes`: path relatif (tanpa domain).
- Frontend: view etape menerima variabel `$etape` (slug) dari `EtapeController` (backend mengirimnya: `view('etape.'.$slug, ['etape' => $slug])`).

### K4. Endpoint JSON

Semua permintaan `fetch` membawa `Accept: application/json`, `X-Requested-With: XMLHttpRequest`, dan `X-CSRF-TOKEN` (dari meta `csrf-token`). Jangan menetapkan `Content-Type` manual pada multipart.

| Endpoint | Permintaan | Respons sukses |
|---|---|---|
| `POST /register` | JSON `{name, email, password}` | 201 `{user, csrf}` |
| `POST /login` | JSON `{email, password}` | 200 `{user, csrf}` |
| `POST /logout` | kosong | 200 `{ok:true}` |
| `PUT /akun` | JSON `{name}` | 200 `{user}` |
| `PUT /akun/password` | JSON `{old, password}` | 200 `{ok:true}` |
| `GET /etape/{slug}/reviews?page=1` | - | 200 `{average, count, items:[Review], has_more, mine}` |
| `POST /etape/{slug}/review` | multipart: `rating`, `comment`, `photos[]` (berkas), `remove_photos[]` (id foto lama) | 200 `{review: Review, summary: {average, count}}` |
| `GET /admin/reviews?etape=&hidden=1` | - | 200 larik `[Review]` (semua ulasan termasuk tersembunyi; `etape` kosong = semua; `hidden=1` = hanya yang tersembunyi) |
| `PATCH /admin/reviews/{id}` | kosong | 200 `{ok:true, is_hidden:bool}` (membalik nilai) |
| `DELETE /admin/review-photos/{id}` | - | 200 `{ok:true}` |

- `csrf` pada register/login adalah token **baru** (sesi diregenerasi saat masuk atau daftar). Frontend wajib memperbarui meta dan header berikutnya.
- Ringkasan `average`: dibulatkan satu desimal; `0` bila belum ada ulasan. `count` dan `average` hanya menghitung ulasan yang tidak tersembunyi.
- `reviews.index`: 4 ulasan per halaman, urut `updated_at` menurun, ulasan tersembunyi dikecualikan; `has_more` true bila masih ada halaman berikutnya; `mine` terisi bila pengguna login dan sudah punya ulasan di etape itu (termasuk tersembunyi).
- `reviews.store` adalah upsert: satu ulasan per pengguna per etape; kiriman kedua mengubah ulasan yang ada.

### K5. Bentuk galat

Status HTTP membawa makna; badan JSON:

```json
{ "kind": "generic", "errors": { "kolom": ["Pesan Indonesia", "English message"] } }
```

`kind` dan `errors` bersifat opsional.

| Status | Arti | Badan |
|---|---|---|
| 401 | Belum login | `{}` |
| 403 | Dilarang (admin mengirim ulasan; non-admin ke endpoint admin) | `{}` |
| 404 | Slug atau id tidak valid | `{}` |
| 419 | Sesi atau CSRF kedaluwarsa | `{}` |
| 422 | Validasi gagal | `{errors:{...}}` |
| 422 | Gagal masuk (kredensial salah) | `{kind:"generic"}`, **tanpa** `errors` (pesan generik, tidak membocorkan email atau sandi mana yang salah) |
| 429 | Terlalu banyak percobaan | `{}` |
| 500 | Penyimpanan gagal (transaksi dibatalkan) | `{kind:"storage"}` |

Untuk permintaan JSON, backend **tidak boleh** menjawab HTML (termasuk 404, 419, 429, 500); untuk permintaan biasa (navigasi), backend menampilkan view `errors/*` milik frontend.

### K6. Objek data

**Review:**

```json
{ "id": 12, "rating": 5, "comment": "teks", "photos": [{"id": 3, "path": "/uploads/reviews/abc.jpg"}],
  "name": "Nama penulis", "sample": false, "created_at": "2026-11-28T09:00:00Z",
  "updated_at": "2026-11-28T09:00:00Z", "etape_slug": "medan", "is_hidden": false }
```

`comment` selalu string (kosong bila tidak ada). `sample` true untuk ulasan contoh berlabel. Tanggal berformat ISO 8601 UTC.

**User:** `{id, name, email, role}`.

### K7. Aturan validasi dan pesan

Kolom galat yang dikenal UI: `name`, `email`, `password`, `old`, `rating`, `comment`, `photos`. Setiap pesan berupa pasangan `[Indonesia, Inggris]`.

| Kolom | Aturan |
|---|---|
| `name` | wajib, 2 sampai 50 karakter (setelah trim) |
| `email` | format valid; unik saat daftar (huruf kecil) |
| `password` | minimal 8 karakter (daftar dan ganti sandi); ganti sandi: `old` harus cocok |
| `rating` | wajib, bilangan bulat 1 sampai 5 |
| `comment` | opsional, maks. 1000 karakter (setelah trim) |
| `photos` | foto lama yang dipertahankan + baru maks. 4; tiap berkas JPG/PNG/WebP, maks. sekitar 2 MB, jenis diverifikasi dari isi berkas |

**Kata-kata pesan harus sama persis dengan prototipe.** Sumbernya `app.js` di zip prototipe: blok `register`, `login`, `changePassword`, `saveReview`. Contoh pesan yang diketahui: "Nama 2 sampai 50 karakter.", "Format email tidak valid.", "Email sudah terdaftar.", "Kata sandi minimal 8 karakter.", "Kata sandi lama salah.", "Kata sandi baru minimal 8 karakter.", "Pilih rating 1 sampai 5.", "Komentar maksimal 1000 karakter.", "Maksimal 4 foto per ulasan." (masing-masing dengan padanan Inggrisnya di `app.js`).

### K8. Aturan bisnis yang berlaku lintas sesi

1. Hanya pengguna login yang boleh mengirim ulasan; **admin tidak boleh** (403).
2. Pendaftaran selalu berperan `user`; admin dibuat seeder dari `.env`.
3. Throttle **6 percobaan per menit** untuk `login`, `register`, dan `reviews.store`.
4. Admin **tetap di halaman asal** setelah masuk (tanpa redirect khusus); tautan "Moderasi" muncul di header.
5. Cap paspor, rantang, dan pilihan bahasa **tetap di peramban** (`localStorage`); server tidak menyentuhnya.
6. Ulasan tersembunyi tidak tampil publik dan tidak dihitung, tetapi pemiliknya tetap melihatnya lewat `mine`.
7. Foto: `path` adalah URL publik di bawah `/uploads/reviews/`.

### K9. Serah terima antarsesi

| Tonggak | Pemilik | Arti | Pesan serah terima ke pengguna |
|---|---|---|---|
| **M0** | Backend | Kerangka Laravel jalan; `routes/web.php` berisi seluruh nama rute K2 (boleh stub); `SlBoot::build()` mengembalikan bentuk K3 (stub: `user` null, `mine` null, `photos` true); `config/etapes.php` ada | "M0 siap: kerangka dan kontrak dasar sudah di cabang backend." |
| **M1** | Backend | Seluruh endpoint K4 berfungsi dan lulus uji kontrak | "M1 siap: endpoint lulus uji kontrak, ini daftar hasil ujinya." |
| **M2** | Frontend | Halaman statis paritas dan `api.js` siap | "M2 siap: halaman dan api.js selesai, siap diintegrasikan." |
| **M3** | Keduanya (pengguna menggabungkan cabang) | Integrasi: alur ulasan, akun, admin berjalan penuh | Hasil uji integrasi dari kedua sisi |
| **M4** | Backend memimpin | Online di hosting terpilih; uji paritas ulang di alamat online | Alamat online dan hasil uji |

Pesan serah terima ditulis singkat (3 sampai 6 kalimat) agar pengguna dapat menempelkannya ke sesi lain.

---

# 2. Prasyarat

| No | Prasyarat | Catatan |
|---|---|---|
| 1 | Zip prototipe (acuan beku) | Baca `app.js` untuk pesan, bentuk galat (`fail()`), data contoh (`seed`, sekitar baris 41-65), dan perilaku `register/login/changePassword/saveReview` |
| 2 | PHP, Composer, dan basis data di lokal | Untuk migrasi, seeder, `APP_KEY` |
| 3 | Keputusan hosting dan basis data (atau izin merekomendasikan) | Fase B1 |

# 3. Arsitektur dan aturan bisnis

- **Satu aplikasi Laravel**, halaman dirender Blade (milik Frontend), autentikasi **sesi bawaan** (tanpa Sanctum, tanpa token API). Endpoint JSON hanya akun, ulasan, admin.
- Konfigurasi aman untuk hosting sederhana (berlaku apa pun hostingnya): `SESSION_DRIVER=file`, `CACHE_STORE=file`, `APP_DEBUG=false`; foto di `public/uploads/reviews` (tanpa `storage:link`); throttle memakai cache berkas. Pastikan `storage/framework/{sessions,cache}` dan `bootstrap/cache` dapat ditulis.
- Skema lewat **migrasi Laravel** (tidak terikat satu mesin basis data). Buang migrasi bawaan yang tidak dipakai (reset kata sandi, antrian, cache).

### Skema

| Tabel | Kolom | Catatan |
|---|---|---|
| `users` | `id`, `name`, `email` (unik), `password` (hash), `role` (`admin`/`user`), timestamps | `role` tidak masuk `$fillable` |
| `reviews` | `id`, `user_id`, `etape_slug`, `rating` (1-5), `comment` (nullable), `is_hidden` (false), **`is_sample` (false)**, timestamps | Unik `(user_id, etape_slug)`; indeks `(etape_slug, is_hidden)`; cascade hapus |
| `review_photos` | `id`, `review_id`, `path`, timestamps | Maks. 4 per ulasan (validasi aplikasi) |

`is_sample` diperlukan agar ulasan contoh berlabel di prototipe tetap tampil. Ini menambah skema di luar ERD lama; **minta persetujuan pengguna** sebelum membuatnya, lalu catat. Alternatif tanpa kolom: tandai pengguna berdomain `contoh.invalid` sebagai contoh.

`config/etapes.php`: lima slug (`medan`, `lawang`, `karo`, `toba`, `nias`), nama, urutan; dipakai validasi dan rute.

### Aturan bisnis tambahan (selain K8)

- `etape_slug` harus salah satu dari `config/etapes.php`.
- Kiriman ganda bersamaan yang melanggar constraint unik: tangkap dan perlakukan sebagai ubah ulasan (bukan galat).
- Ulasan dan foto disimpan dalam **satu transaksi**; bila gagal, tidak ada baris dan berkas foto yang sudah tertulis dihapus (jawab 500 `{kind:"storage"}`).
- Pengguna hanya mengubah ulasannya sendiri (ambil lewat relasi akun login, tanpa Policy).
- Pengalihan hanya ke path internal yang sah (cegah open redirect).
- Pengguna contoh (`is_sample`) dibuat dengan kata sandi yang tidak dapat dipakai masuk (prototipe menolak login akun contoh).

### Penanganan foto

Foto lolos validasi diproses ulang dengan **GD**: dibaca, diperkecil (sisi terpanjang sekitar 1000 px), disimpan ulang sebagai JPEG/WebP dengan nama acak. Ini menghapus EXIF (lokasi) dan payload tersisip. **Bila GD tidak tersedia**, `SL_BOOT.photos = false` dan permintaan yang membawa foto ditolak. `public/uploads/.htaccess` mematikan eksekusi skrip (`RemoveHandler .php .phtml`, `php_flag engine off` bila diizinkan) dan hanya melayani gambar. Berkas yang sudah tertulis dihapus bila transaksi gagal. Teks ulasan tidak pernah di-render sebagai HTML oleh server (JSON apa adanya).

# 4. Struktur yang menjadi milikmu

```
app/Http/Controllers/{EtapeController,ReviewController,AuthController,AccountController}.php
app/Http/Controllers/Admin/ReviewController.php
app/Http/Requests/StoreReviewRequest.php        (aturan + pesan dwibahasa)
app/Http/Middleware/EnsureAdmin.php             (403 bila bukan admin)
app/Models/{User,Review,ReviewPhoto}.php
app/Support/SlBoot.php                          (K3)
config/etapes.php
database/migrations/   database/seeders/        (admin dari .env, ulasan contoh dari app.js)
routes/web.php         tests/Feature/           (uji kontrak)
public/uploads/reviews/ + .htaccess
```

`EtapeController@show($slug)`: validasi slug (404), kirim `view('etape.'.$slug, ['etape' => $slug])`. `EtapeController@reviews`: sesuai K4. Hubungan model: `User hasMany Review`; `Review belongsTo User`, `hasMany ReviewPhoto`. Helper tunggal untuk respons 422 dwibahasa agar semua galat berbentuk K5.

Seeder: admin dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` (tidak di-commit; `Hash::make` di lokal); ulasan contoh berlabel **disalin persis** dari `app.js` (`is_sample = true`).

---

# 5. Fase kerja

Tenggat pengguna: **2 Desember 2026**. Tiap fase punya keluaran dan uji penerimaan.

### Fase B0: Kerangka (bangun lebih dulu; membuka jalan Frontend → tonggak **M0**)
- Buat proyek Laravel; atur `.env`; buang migrasi bawaan yang tidak dipakai.
- `config/etapes.php`; `routes/web.php` berisi **seluruh nama rute K2** (kontroler boleh stub); `App\Support\SlBoot::build()` stub sesuai K3.
- Rute `galat/{kode}` dan `EtapeController@show` sudah mengirim `$etape`.
- **Uji:** `php artisan serve` jalan; `php artisan route:list` menampilkan semua nama rute K2; `SlBoot::build('medan')` mengembalikan bentuk K3.
- **Serah terima:** pesan **M0** ke pengguna.

### Fase B1: Pilih dan uji hosting (jalankan paralel; menentukan GD dan unggahan)
- Tanya pengguna: sudah punya pilihan hosting dan basis data? Bila belum, rekomendasikan satu atau dua kandidat berdasarkan kriteria: mendukung versi PHP yang dibutuhkan Laravel, menyediakan basis data relasional, ekstensi **GD**, folder unggahan dapat ditulis, cara memasang `vendor` (Composer atau unggah dari lokal), alamat online (HTTPS lebih baik). **Jangan menyatakan spesifikasi hosting dari ingatan; verifikasi lewat dokumentasi atau uji langsung.**
- Unggah proyek kosong; tentukan penempatan isi `public/` dan folder aplikasi (folder aplikasi tidak boleh dapat diakses dari web); pasang basis data; cek versi PHP, GD, `post_max_size`, `upload_max_filesize`.
- Uji **POST JSON** dan **POST multipart** dari peramban (proteksi bot sebagian hosting dapat menghalangi `fetch`/POST).
- **Uji:** halaman, POST JSON, dan POST multipart berjalan **online**. Catat hasil GD.

### Fase B2: Data
- Migrasi tiga tabel (setelah persetujuan `is_sample`), model dan relasi, seeder (admin `.env`, ulasan contoh dari `app.js`).
- **Uji:** `migrate:fresh --seed` sukses; admin ada; ulasan contoh berlabel muncul dari kueri; constraint unik `(user_id, etape_slug)` bekerja.

### Fase B3: Autentikasi dan akun
- `register`, `login`, `logout`, `account.update`, `account.password` sesuai K4, K5, K7; sesi diregenerasi saat masuk/daftar dan respons memuat `csrf` baru; throttle 6/menit; `EnsureAdmin`; `SlBoot::build()` asli (user, photos, routes).
- Gagal login selalu 422 `{kind:"generic"}` tanpa `errors`. Akun contoh tidak bisa login.
- **Uji:** daftar selalu `role=user` (coba kirim `role=admin`, harus diabaikan); email ganda 422; throttle menjawab 429 pada percobaan ketujuh dalam semenit; token CSRF baru berfungsi pada POST berikutnya.

### Fase B4: Ulasan dan foto (→ **M1** bersama B5)
- `reviews.index` dan `reviews.store` (upsert, transaksi, validasi K7, foto lewat GD, `mine`, `has_more`, `summary`); `SlBoot.mine` untuk halaman etape.
- **Uji:** setiap baris K4 dan K5 untuk ulasan lulus; admin mengirim ulasan = 403; foto ke-5 ditolak 422; berkas bukan gambar (mis. `.php` berekstensi `.jpg`) ditolak; EXIF hilang; ulasan tersembunyi tidak dihitung tetapi muncul di `mine`.

### Fase B5: Admin dan galat JSON
- `admin.reviews`, `admin.reviews.toggle`, `admin.photos.destroy`; `GET /admin` (non-admin login = 403; tamu = cangkang).
- Pastikan semua galat untuk permintaan JSON berbentuk K5 (404, 419, 429, 500 tidak boleh HTML).
- **Uji:** non-admin mendapat 403 di ketiga endpoint admin; penghapusan foto juga menghapus berkasnya.

### Fase B6: Uji kontrak dan keamanan (→ tonggak **M1**)
- Tulis `tests/Feature` yang mencakup seluruh tabel K4 dan K5; jalankan `php artisan test`.
- Periksa: CSRF aktif (POST tanpa token = 419); `role` tidak bisa diisi dari input; unggahan tidak dapat mengeksekusi skrip; tidak ada kebocoran informasi pada pesan login; `APP_DEBUG=false`.
- **Serah terima:** pesan **M1** beserta ringkasan hasil uji dan contoh `curl` untuk tiap endpoint (agar Frontend dapat memeriksa).

### Fase B7: Integrasi (M3) dan rilis online (M4)
- Setelah pengguna menggabungkan cabang: bantu menelusuri galat integrasi sisi server.
- Pasang basis data final dan berkas di hosting terpilih (vendor lewat Composer atau unggah), `.env` produksi (`APP_DEBUG=false`), jalankan seeder admin, uji ulang kontrak di alamat online.
- **Uji:** daftar uji kontrak lulus di alamat online; sesi Frontend menjalankan uji paritas di sana.

### Fase B8: Sinkronkan dokumen (tanya izin dulu)
- `srs-final.md` dan `rancangan-backend-final.md` masih menyebut MySQL dan InfinityFree sebagai ketentuan; ubah menjadi "pilihan tim" dan catat pilihan akhir. Perbarui bagian endpoint bila kontrak ini berbeda dari revisi 3 (mis. `GET /admin/reviews`, `galat/{kode}`, tambahan `is_sample`).

**Bila waktu mepet:** B0, B1, B2, B3 dulu; lalu B5; lalu B4 tanpa foto; lalu foto. Pemangkasan foto berarti `SL_BOOT.photos = false` dan dicatat sebagai penyimpangan.

# 6. Format laporan

Setelah tiap fase: apa yang dikerjakan, uji yang dijalankan dan hasilnya (termasuk yang **belum** diuji), penyimpangan dari kontrak, dan pertanyaan terbuka. Pada tonggak M0 dan M1, tulis juga pesan serah terima singkat untuk sesi Frontend.

# 7. Pertanyaan terbuka (tanyakan satu per satu saat relevan)

| Hal | Kapan | Catatan |
|---|---|---|
| Hosting dan basis data | B1 | Bebas dipilih; syarat: online. Boleh minta Claude merekomendasikan |
| Kolom `is_sample` | B2 | Perlu persetujuan; alternatif domain `contoh.invalid` |
| GD tidak tersedia | B1 | Foto dinonaktifkan; dicatat sebagai penyimpangan |
| Proteksi bot menghalangi `fetch`/POST | B1 | Pertimbangkan hosting lain; cadangan terakhir: foto sebagai data URL dalam JSON seperti prototipe (tinjau batas ukuran), perubahan kontrak harus disepakati dengan Frontend |
| Izin mengedit `srs-final.md` dan `rancangan-backend-final.md` | B8 | Sinkronisasi ketentuan |

**Keterbatasan yang diterima (bukan tugas):** cap dan rantang di peramban; tanpa verifikasi email dan reset kata sandi lewat email (rating dapat dimanipulasi banyak akun, dikurangi throttle dan moderasi); pengguna tidak dapat menghapus akunnya sendiri.
