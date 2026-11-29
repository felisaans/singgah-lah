# Rencana Migrasi Singgah Lah ke Laravel (instruksi kerja untuk Claude)

> Dokumen ini berisi semua yang harus dikerjakan Claude untuk memindahkan prototipe HTML Singgah Lah ke Laravel. Baca seluruhnya sebelum bertindak, lalu kerjakan fase demi fase.
> Dasar: pemeriksaan zip `singgah-lah-html-prototype-latest.zip`, `srs-final.md` (v0.4), dan `rancangan-backend-final.md` (revisi 3).
> Status: rencana, belum dijalankan.

---

## 0. Tujuan, ketentuan, dan aturan main

**Tujuan.** Hasil di Laravel harus **persis seperti prototipe**: semua tampilan, animasi, teks, perilaku, dan alur fitur. Satu-satunya perbedaan yang diizinkan: akun dan ulasan pindah dari `localStorage` ke server.

**Ketentuan dosen.** Hanya **Laravel** yang wajib. **Basis data dan hosting bebas dipilih**, yang penting situs **berjalan online**. Jangan menganggap MySQL atau InfinityFree sebagai keharusan; keduanya hanya kandidat. Pilihan ditetapkan di Fase 1 bersama pengguna.

**Aturan main:**

1. **Salin, jangan tulis ulang.** Pindahkan markup, CSS, dan JS prototipe apa adanya. Ubah hanya "titik sambung" di bagian 4.
2. **Jangan memperbaiki, merapikan, atau menambah tampilan.** Ide perbaikan dicatat di akhir laporan, bukan dikerjakan.
3. **Baca hanya yang diperlukan.** Jangan membaca ulang seluruh HTML besar (toba.html 110 KB, dst.). Gunakan pencarian teks (`grep`) dan baca potongan yang relevan.
4. **Jangan menebak.** Bila ada yang kurang (bagian 2 dan 9), tanyakan **satu pertanyaan singkat**, lalu lanjut.
5. **Jangan lanjut sebelum uji penerimaan fase lulus.** Laporkan hasil tiap fase dalam beberapa kalimat.
6. **Bahasa:** balas dalam bahasa Indonesia. Teks antarmuka tetap dwibahasa seperti prototipe (ID/EN).
7. **Tidak ada fabrikasi hasil uji.** Katakan apa yang diuji dan apa yang belum.

---

## 1. Prasyarat (cek di awal, minta ke pengguna bila belum ada)

| No | Prasyarat | Catatan |
|---|---|---|
| 1 | **Folder `img/` lengkap** dari salinan kerja pengguna | Zip hanya berisi `img/toba-danau.png`, padahal HTML merujuk sekitar 24 berkas lain (Karo 10, Nias 6, proses ulos 8) ditambah gambar yang dirujuk lewat JS di Medan dan Toba. Tanpa ini, uji kesamaan tampilan tidak sahih. **Minta sebelum Fase 3.** |
| 2 | **Satu zip acuan beku** | Semua perbandingan memakai satu versi. Bila pengguna mengubah prototipe sesudahnya, terapkan perubahan itu ke Laravel dan catat. |
| 3 | **Pilihan hosting dan basis data** (atau izin Claude merekomendasikan) | Lihat Fase 1 dan bagian 9. |
| 4 | **PHP, Composer, dan basis data di lokal** | Untuk migrasi, seeder, dan `APP_KEY`. |

---

## 2. Inventaris prototipe (hasil pemeriksaan)

| Berkas | Ukuran | Peran | Tujuan di Laravel |
|---|---|---|---|
| `index.html` | 55 KB | Peta lima etape; 1 `<style>` inline (21 KB), 3 `<script>` inline | `resources/views/index.blade.php` |
| `medan`, `lawang`, `karo`, `toba`, `nias` `.html` | 68, 75, 68, 110, 52 KB | Halaman etape. `body[data-etape]`; head sendiri (font Google), style inline 11 sampai 30 KB, 1 sampai 4 script inline; `<section id="ulasan" data-ulasan="{slug}">` | `resources/views/etape/{slug}.blade.php` |
| `kredit.html` | 4,5 KB | Statis, 16 gambar | `resources/views/kredit.blade.php` |
| `akun.html`, `admin.html`, `galat.html` | 3,3 / 2,2 / 1,7 KB | **Cangkang kosong**; isi digambar `ui.js` menurut `body[data-page]` | view `akun`, `admin`, dan `errors/403,404,419,429` |
| `shared.css` | 38 KB | Gaya bersama | `public/css/shared.css`, **tidak diubah** |
| `shared.js` | 37 KB | Peta, transisi, paspor, rantang, bahasa, misi, navigasi bab | `public/js/shared.js`, hanya titik sambung |
| `ui.js` | 31 KB | Header akun, ulasan, dialog masuk/daftar, halaman akun/admin/galat | `public/js/ui.js`, hanya titik sambung |
| `app.js` | 13 KB | **Server tiruan `SLAPP`** (localStorage) | **Dihapus**, diganti `public/js/api.js` |
| `img/` | 548 KB (1 berkas) | Foto dan ilustrasi | `public/img/` (lengkap, lihat prasyarat 1) |

**Fakta yang memudahkan:**

- Tidak ada token Blade (`{{`, `{!!`, `@if`, `@include`, `@php`, `@csrf`, dst.) di seluruh HTML, CSS, JS. Style dan script inline aman dipindah apa adanya. **Tetap jalankan `grep` ulang di awal** untuk memastikan zip yang dipakai sama.
- Header kelima halaman etape identik. Header `index`, serta header `kredit/akun/admin/galat`, masing-masing berbeda sedikit. Layout menyediakan bagian yang bisa diisi per view (`@yield`/`@stack`), bukan memaksa satu header.
- `<head>` tiap halaman etape berbeda (tautan font, `theme-color`, style inline). Simpan di `@push('head')`.
- Skrip di akhir body (urutan wajib): `app.js`, `shared.js`, `ui.js`, lalu script inline halaman. Di Laravel: `SL_BOOT`, `api.js`, `shared.js`, `ui.js`, lalu script inline halaman.
- Atribut body per halaman: `data-etape`, `data-mode="siang"` (Lawang), `data-t="sarapan"` (Medan), `data-page` (akun/admin/galat/kredit). Isi lewat `@yield`.
- Font Google dipanggil dari `shared.css` dan head halaman; biarkan.

---

## 3. Arsitektur target

- **Satu aplikasi Laravel**, halaman dirender **Blade**, konten etape statis di view. Autentikasi **sesi bawaan Laravel** (tanpa Sanctum, tanpa token API).
- Endpoint JSON kecil hanya untuk akun dan ulasan.
- **Cap paspor, rantang, bahasa tetap di peramban** (`localStorage`: `sl-passport`, dst.). Server tidak menyentuhnya. Tidak ada endpoint paspor.
- Konfigurasi aman untuk hosting sederhana (berlaku apa pun hostingnya): `SESSION_DRIVER=file`, `CACHE_STORE=file`, `APP_DEBUG=false`; foto di `public/uploads/reviews` (tanpa `storage:link`); throttle memakai cache berkas.
- Skema dibuat lewat **migrasi Laravel** sehingga tidak terikat satu mesin basis data.

### Basis data

| Tabel | Kolom | Catatan |
|---|---|---|
| `users` | `id`, `name`, `email` (unik), `password` (hash), `role` (`admin`/`user`), timestamps | `role` tidak masuk `$fillable` |
| `reviews` | `id`, `user_id`, `etape_slug`, `rating` (1-5), `comment` (nullable), `is_hidden` (bawaan false), **`is_sample` (bawaan false)**, timestamps | Unik `(user_id, etape_slug)`; indeks `(etape_slug, is_hidden)`; cascade hapus |
| `review_photos` | `id`, `review_id`, `path`, timestamps | Maks. 4 per ulasan (validasi aplikasi) |

`is_sample` perlu agar ulasan contoh berlabel di prototipe tetap tampil (bagian 4.5). Ini menambah skema di luar ERD lama; minta persetujuan pengguna dan catat bila disetujui.

`config/etapes.php`: lima slug (`medan`, `lawang`, `karo`, `toba`, `nias`), nama, urutan; dipakai validasi dan rute. Migrasi bawaan Laravel yang tidak dipakai (reset kata sandi, antrian, cache) dibuang.

### Rute

| Method | Rute | Akses | Fungsi |
|---|---|---|---|
| GET | `/` | Publik | Beranda |
| GET | `/etape/{slug}` | Publik | Halaman etape; slug di luar lima etape = 404 |
| GET | `/kredit` | Publik | Kredit |
| GET | `/akun`, `/admin` | Publik (cangkang) | Cangkang; `/admin` untuk pengguna login non-admin = view 403 |
| POST | `/register`, `/login` | Tamu, throttle 6/menit | JSON `{user, csrf}` atau `{errors}`; GET `/register`, `/login` = halaman cadangan |
| POST | `/logout` | Login | Keluar |
| PUT | `/akun`, `/akun/password` | Login | Ganti nama; ganti kata sandi (wajib sandi lama) |
| GET | `/etape/{slug}/reviews?page=` | Publik | `{average, count, items, has_more, mine}` |
| POST | `/etape/{slug}/review` | Login, throttle 6/menit | Upsert ulasan (multipart); `{review, summary}` |
| GET | `/admin/reviews?etape=&hidden=` | Admin | Daftar ulasan JSON (semua, termasuk tersembunyi) |
| PATCH | `/admin/reviews/{id}` | Admin | Membalik `is_hidden` |
| DELETE | `/admin/review-photos/{id}` | Admin | Hapus satu foto |

`/admin/users` (kelola pengguna) **tidak ada di prototipe**; jangan dikerjakan.

### Aturan bisnis

1. Hanya pengguna login yang boleh mengirim ulasan; **admin tidak boleh** (403).
2. `etape_slug` harus salah satu dari `config/etapes.php`.
3. Satu ulasan per pengguna per etape; pengiriman kedua mengubah yang ada. Bila bentrok constraint unik karena kiriman ganda, tangkap dan perlakukan sebagai ubah.
4. Ulasan dan foto disimpan dalam **satu transaksi**; bila gagal, tidak ada baris dan berkas foto yang sudah tertulis dihapus.
5. Ulasan tersembunyi tidak muncul di daftar publik dan rata-rata; **pemiliknya tetap melihatnya** (lewat `mine`).
6. Pendaftaran selalu `role=user`. Admin pertama dibuat seeder dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` (tidak di-commit).
7. Pengalihan setelah masuk/daftar hanya ke path internal yang sah (cegah open redirect). Admin **tetap di halaman asal**, tanpa redirect khusus.
8. Cap tidak ditangani server.

### Validasi ulasan

`rating` wajib bilangan bulat 1 sampai 5; `comment` opsional maks. 1000 karakter; foto lama + baru maks. 4, tiap berkas JPG/PNG/WebP, maks. sekitar 2 MB, jenis diverifikasi dari isi berkas; `remove_photos[]` hanya id foto milik ulasan itu.

### Penanganan foto

Foto lolos validasi diproses ulang dengan **GD** (perkecil sisi terpanjang sekitar 1000 px, simpan ulang JPEG/WebP, nama acak) sehingga EXIF hilang. **Bila GD tidak tersedia, unggah foto dinonaktifkan** (form hanya rating dan komentar). `public/uploads/.htaccess` mematikan eksekusi skrip dan hanya melayani gambar. Ulasan dirender sebagai teks biasa (Blade meng-escape; JS memakai `textContent`).

---

## 4. Titik sambung: satu-satunya yang boleh diubah

Nomor baris mengacu pada zip saat ini dan bisa bergeser; cari dengan `grep`. Catat setiap perubahan agar bisa diaudit dengan `diff`.

### 4.1 Tautan halaman dan rute

Layout Blade menyisipkan, **sebelum** `api.js`:

```html
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>window.SL_BOOT = @json([
  'user'   => /* {id,name,role} atau null */,
  'mine'   => /* ulasan milik pengguna, hanya halaman etape; selain itu null */,
  'photos' => /* true bila GD tersedia */,
  'routes' => [ 'home'=>..., 'akun'=>..., 'admin'=>..., 'kredit'=>...,
                'galat403'=>..., 'etape'=>['medan'=>..., 'lawang'=>..., 'karo'=>..., 'toba'=>..., 'nias'=>...] ],
]);</script>
```

| Lokasi | Isi sekarang | Perubahan |
|---|---|---|
| `shared.js` baris 8-12 (`ETAPES[].page`) | `'medan.html'`, dst. | `SL_BOOT.routes.etape[id]` |
| `shared.js` string `MAPHTML` (pin peta) | `href="medan.html"` dst. | Ganti `href` dengan rute etape; atribut `data-go` tidak berubah |
| `shared.js` baris 273, 286, 324 | `'index.html'` | `SL_BOOT.routes.home` |
| `ui.js` baris 18 (`here()`) | nama berkas dari `pathname` | Turunkan dari `pathname` Laravel atau `body[data-page]` |
| `ui.js` baris 42, 43, 95, 253, 264, 272, 273, 308, 309 | `admin.html`, `akun.html`, `index.html`, `kredit.html`, `galat.html?kode=403` | Rute dari `SL_BOOT.routes` |
| Markup HTML (brand, Beranda, tombol kembali, tautan Kredit) | `href="index.html"` dst. | `route()` di Blade |
| Transisi (`shared.js` baris 145, 152) | `sessionStorage 'sl-arrive'` lalu `location.href` | **Tidak diubah** (satu origin) |

### 4.2 Server tiruan menjadi server nyata (`api.js`)

Tulis `public/js/api.js` yang mendefinisikan `window.SLAPP` dengan **nama metode dan bentuk hasil yang sama** seperti `app.js`, agar `ui.js` nyaris tidak berubah. Metode sinkron di prototipe (`me`, `myReview`) dilayani dari data yang sudah ada di halaman; sisanya mengembalikan Promise lewat `fetch`.

| Metode `SLAPP` | Perilaku di Laravel |
|---|---|
| `me()` | **Sinkron.** Dari `SL_BOOT.user`; diperbarui setelah masuk, daftar, keluar, ubah nama |
| `myReview(slug)` | **Sinkron.** Dari cache: diisi `SL_BOOT.mine`, lalu dari kunci `mine` pada respons `GET /etape/{slug}/reviews`. Setelah masuk/daftar lewat dialog, `api.js` mengambil ulasan etape yang sedang dibuka **sebelum** menyelesaikan Promise, agar form langsung terisi tanpa muat ulang |
| `register(d)`, `login(d)` | `POST /register`, `POST /login` (JSON). Sukses `{user, csrf}`; **perbarui meta dan header CSRF** karena sesi diregenerasi. Gagal 422/429 |
| `logout()` | `POST /logout` |
| `updateName(name)`, `changePassword(old, new)` | `PUT /akun`, `PUT /akun/password` |
| `reviews(slug, page)` | `GET /etape/{slug}/reviews?page=`; 4 ulasan per halaman, urut `updated_at` menurun, tersembunyi dikecualikan |
| `saveReview(slug, d)` | `POST /etape/{slug}/review` multipart. Foto dari UI berupa **data URL** (hasil perkecilan 800 px di `ui.js`) diubah `api.js` menjadi Blob lalu dikirim `photos[]`; `removePhotos` dikirim `remove_photos[]`. Respons `{review, summary}`; abaikan `stamp` |
| `adminReviews(f)`, `adminToggle(id)`, `adminDeletePhoto(id)` | `GET /admin/reviews`, `PATCH /admin/reviews/{id}`, `DELETE /admin/review-photos/{id}` |
| `passport()`, `resetDemo()` | **Dibuang.** `shared.js` baris 36: variabel `acc` menjadi `{}`; `ui.js` baris 266: hapus cadangan `A.passport()` |

**Bentuk data ulasan** (`withUser` di `app.js`): `{id, rating, comment, photos:[{id,path}], name, sample, created_at, updated_at, etape_slug, is_hidden}`. `path` foto kini URL publik (`/uploads/reviews/...`); `img.src = p.path` di UI tetap berfungsi.

### 4.3 Kontrak galat dan pesan (harus sama dengan prototipe)

- **Baca dulu `app.js`**: fungsi `fail()` dan blok `register`, `login`, `changePassword`, `saveReview`. Tiru bentuk objek galat `{status, kind, errors}` dan **salin kata-kata pesan persis**.
- Pesan validasi berupa pasangan `[Indonesia, Inggris]` per kolom. Pesan yang diketahui: nama 2 sampai 50 karakter; format email tidak valid; email sudah terdaftar; kata sandi minimal 8 karakter; kata sandi lama salah; kata sandi baru minimal 8 karakter; pilih rating 1 sampai 5; komentar maksimal 1000 karakter; maksimal 4 foto per ulasan.
- Di Laravel, satu helper menghasilkan semua respons 422 berbentuk `{errors: {kolom: [id, en]}}`.
- Gagal login selalu **pesan generik** (`kind: 'generic'`), tanpa membedakan email atau sandi.
- Throttle 6/menit untuk login, daftar, kirim ulasan; 429 memicu pesan atau halaman 429 seperti prototipe.
- Respons 401 (belum login), 403, 404, 419, dan galat penyimpanan harus dipetakan ke `{status}` yang dipahami `errMsg(er)` di `ui.js` (cek fungsinya).

### 4.4 Halaman akun, admin, galat

- Ketiganya tetap **cangkang yang digambar `ui.js`** menurut `body[data-page]` supaya identik. Data dari endpoint 4.2.
- `GET /akun` dan `GET /admin` menyajikan cangkang untuk tamu; `ui.js` membuka dialog masuk lalu mengembalikan ke beranda saat ditutup (perilaku prototipe). Non-admin di `/admin` mendapat view 403. **Semua endpoint JSON tetap dijaga middleware `auth` dan `admin`**, sehingga cangkang tidak membuka data.
- Galat: prototipe membaca `?kode=` dari URL. View `errors/403,404,419,429` memakai cangkang galat yang sama dengan `body[data-kode]`; beri `ui.js` cadangan membaca atribut itu bila parameter URL tidak ada. 419 menampilkan ajakan masuk kembali.
- **Teks footer prototipe wajib diganti:** "Prototipe. Akun dan ulasan disimpan di peramban ini, bukan di server." (dan teks demo sejenis). Cari kata "Prototipe" dan "demo" di semua berkas. Ini satu-satunya perubahan teks yang disengaja.

### 4.5 Data contoh dan admin

- Prototipe menyemai ulasan contoh berlabel (`app.js`, fungsi `seed`, sekitar baris 41-65) dan admin demo. Pindahkan ulasan contoh ke **seeder**, **salin teksnya persis**, set `is_sample = true`. Pengguna contoh dibuat dengan kata sandi yang tidak dapat dipakai masuk (prototipe menolak login akun contoh). Admin demo diganti admin dari `.env`.
- Bila GD tidak tersedia: `SL_BOOT.photos = false`; sembunyikan pengunggah foto di form (satu-satunya perubahan `ui.js` tambahan, dan dicatat sebagai penyimpangan).

---

## 5. Struktur proyek

```
app/Http/Controllers/{EtapeController,ReviewController,AuthController,AccountController}.php
app/Http/Controllers/Admin/ReviewController.php
app/Http/Requests/StoreReviewRequest.php        (aturan + pesan dwibahasa)
app/Http/Middleware/EnsureAdmin.php             (403 bila bukan admin)
app/Models/{User,Review,ReviewPhoto}.php
config/etapes.php
database/migrations/  database/seeders/         (admin dari .env, ulasan contoh)
resources/views/layouts/app.blade.php           (head, header, dialog, SL_BOOT, skrip)
resources/views/{index,kredit,akun,admin}.blade.php
resources/views/etape/{medan,lawang,karo,toba,nias}.blade.php
resources/views/errors/{403,404,419,429}.blade.php
public/css/shared.css   public/js/{shared,ui,api}.js   public/img/
public/uploads/reviews/ + .htaccess
```

Hubungan model: `User hasMany Review`; `Review belongsTo User`, `Review hasMany ReviewPhoto`. Pengguna hanya mengubah ulasannya sendiri (ambil lewat relasi akun login, tanpa Policy). Admin tidak dapat menurunkan perannya sendiri (bila ada fitur ubah peran; prototipe tidak punya).

---

## 6. Fase kerja

Tenggat pengguna: **2 Desember 2026**. Tiap fase punya keluaran dan uji penerimaan.

### Fase 0: Persiapan
- Jalankan `grep` token Blade pada zip acuan; buat inventaris gambar yang dirujuk HTML dan JS; minta `img/` lengkap bila belum ada.
- Buat proyek Laravel; buang migrasi bawaan yang tidak dipakai; atur `.env` (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `APP_DEBUG=false`).
- **Uji:** `php artisan serve` menampilkan halaman awal.

### Fase 1: Pilih dan uji hosting
- Tanya pengguna: sudah punya pilihan hosting dan basis data? Bila belum, rekomendasikan satu atau dua kandidat berdasarkan kriteria: mendukung versi PHP yang dibutuhkan Laravel, menyediakan basis data relasional, ekstensi **GD**, folder unggahan dapat ditulis, cara memasang `vendor` (Composer atau unggah dari lokal), dan alamat online (HTTPS lebih baik). **Jangan menyatakan spesifikasi hosting dari ingatan; verifikasi lewat dokumentasi atau uji langsung.**
- Unggah proyek kosong; tentukan penempatan isi `public/` dan folder aplikasi (folder aplikasi tidak boleh dapat diakses dari web); pasang basis data; cek versi PHP, GD, `post_max_size`, `upload_max_filesize`.
- Uji **POST JSON** dan **POST multipart** dari peramban (proteksi bot sebagian hosting dapat menghalangi `fetch`/POST).
- **Uji:** halaman, POST JSON, dan POST multipart berjalan **online**. Catat hasil GD (menentukan foto aktif atau tidak).

### Fase 2: Data dan akun
- Migrasi tiga tabel, `config/etapes.php`, seeder (admin dari `.env`, ulasan contoh).
- Register, login, logout, akun, throttle, middleware `admin`, helper pesan dwibahasa.
- **Uji:** admin dapat login; pendaftaran selalu `role=user`; throttle menjawab 429 pada percobaan ketujuh dalam semenit.

### Fase 3: Halaman statis (paritas visual)
- Salin `shared.css`, `shared.js`, `ui.js`, `img/` ke `public/`.
- Buat layout dan tujuh view (index, lima etape, kredit) memakai potongan prototipe apa adanya; terapkan titik sambung 4.1. Sementara, `api.js` boleh berupa salinan `app.js` agar halaman berjalan penuh.
- **Uji:** tampilan, animasi, transisi, misi, dan paspor sama dengan prototipe pada 1440 px dan 390 px, tanpa galat konsol.

### Fase 4: Ulasan
- Tulis `api.js` asli (bagian 4.2) dan hapus `app.js`.
- Endpoint ulasan, `StoreReviewRequest`, upsert dalam transaksi, foto lewat GD, kontrak galat 4.3, dialog masuk/daftar tersambung (CSRF diperbarui setelah login).
- **Uji:** seluruh baris "Ulasan" dan "Dialog masuk/daftar" pada bagian 7 lulus.

### Fase 5: Akun, admin, galat
- View `akun`, `admin`, `errors/*`; endpoint admin; ganti teks footer prototipe.
- **Uji:** moderasi menyembunyikan ulasan dari daftar publik dan rata-rata, tetapi tetap terlihat oleh pemiliknya; non-admin mendapat 403.

### Fase 6: Paritas dan audit
- Jalankan seluruh daftar bagian 7; perbaiki selisih; audit `diff` berkas yang disalin.
- **Uji:** tidak ada selisih terbuka; `diff` hanya menyentuh titik sambung.

### Fase 7: Rilis online
- Pasang basis data final dan berkas di hosting terpilih; atur `.env` produksi (`APP_DEBUG=false`); jalankan seeder admin; uji ulang daftar paritas di alamat online.
- **Uji:** daftar paritas lulus di alamat online.

### Fase 8: Sinkronkan dokumen (tanya dulu sebelum mengedit)
- `srs-final.md` dan `rancangan-backend-final.md` masih menyebut MySQL dan InfinityFree sebagai ketentuan; sesuaikan menjadi "pilihan tim" dan catat pilihan akhir. Minta izin pengguna dulu.
- Dokumen RPL yang belum ada: diagram aktivitas, class diagram, DFD, tabel black-box testing; susun sesuai sistem final.

**Bila waktu mepet:** urutan 0, 1, 2, 3 menghasilkan situs online yang terlihat sama. Lalu 5, lalu 4 tanpa foto, lalu foto. Pemangkasan foto berarti menonaktifkan pengunggah (`SL_BOOT.photos = false`) dan dicatat sebagai penyimpangan.

---

## 7. Daftar uji paritas

Uji tiap baris di prototipe **dan** di Laravel pada lebar **1440 px dan 390 px**; hasil harus sama dan konsol tanpa galat. Simpan tangkapan layar berpasangan bila alat tersedia.

| Area | Yang diuji |
|---|---|
| Beranda | Peta dan lima pin berurutan, sapaan, tombol Paspor, pengalih ID/EN, tautan Kredit di footer |
| Transisi | Kendaraan tiap segmen (betor, bus, jip, feri, kapal), tombol lewati, reduced motion, panel paspor dan rantang saat tiba |
| Medan | Skrol berbasis jam dan mode malam, panel jam lengket, flip menu, misi dan stempel, navigasi bab |
| Bukit Lawang | Mode siang/malam, tolok lengket, catatan lapangan, misi, navigasi bab |
| Tanah Karo | Peta pasar, misi, navigasi bab |
| Danau Toba | Navigasi melingkar, bab "Adat dan budaya" dengan bagian ulos (`#ulos`), delapan item navigasi, misi |
| Nias | Gosokan batu, misi lompat batu, navigasi bab |
| Paspor dan rantang | Cap hanya dari misi (3 keberhasilan, satu cap per etape, tanggal pertama dipertahankan), bertahan setelah muat ulang; rantang tambah/hapus |
| Bahasa | ID/EN di semua halaman dan pesan galat; teks Inggris kosong jatuh ke Indonesia |
| Dialog masuk/daftar | Terbuka di halaman aktif, ganti masuk/daftar, galat per kolom, tertutup tanpa pindah halaman, tombol Masuk di header, nama dan tautan Moderasi untuk admin |
| Ulasan | Tamu melihat ajakan masuk; rating, komentar, 1 sampai 4 foto; edit dengan foto lama terisi; batas 1000 karakter dan 4 foto; ringkasan dan paginasi (4 per halaman) terbarui; ulasan contoh berlabel |
| Akun | Ganti nama dan sandi (dengan sandi lama), keluar, daftar cap |
| Admin | Filter etape dan tersembunyi, sembunyikan/tampilkan, hapus foto; tersembunyi hilang dari etape dan rata-rata |
| Galat | Tampilan 403, 404, 419, 429 |
| Keamanan | CSRF aktif; `role` tidak bisa diisi dari pendaftaran; teks ulasan tampil sebagai teks biasa; folder unggahan tidak mengeksekusi skrip; EXIF foto hilang |
| Audit berkas | `shared.css` identik; `shared.js` dan `ui.js` berbeda hanya di titik sambung 4.1, 4.2, 4.4; HTML tiap halaman berbeda hanya di tautan, atribut body, dan teks footer |

---

## 8. Format laporan Claude

Setelah tiap fase, laporkan singkat: apa yang dikerjakan, uji yang dijalankan dan hasilnya (termasuk yang **belum** diuji), penyimpangan dari paritas, dan pertanyaan terbuka. Jangan menyatakan sesuatu "persis sama" tanpa uji yang mendukung.

---

## 9. Keputusan dan pertanyaan terbuka (tanyakan satu per satu saat relevan)

| Hal | Kapan ditanya | Catatan |
|---|---|---|
| Folder `img/` lengkap | Fase 0 | Prasyarat; tanpa itu uji visual tidak sahih |
| Hosting dan basis data | Fase 1 | Bebas dipilih; syarat: online. Boleh minta Claude merekomendasikan |
| Kolom `is_sample` pada `reviews` | Fase 2 | Perlu agar ulasan contoh berlabel tetap tampil; alternatif tanpa kolom: tandai pengguna berdomain `contoh.invalid` |
| GD tidak tersedia | Fase 1 | Foto dinonaktifkan; dicatat sebagai penyimpangan |
| Proteksi bot menghalangi `fetch`/POST | Fase 1 | Pertimbangkan hosting lain; cadangan terakhir: kirim foto sebagai data URL dalam JSON seperti prototipe (tinjau batas ukuran) |
| Izin mengedit `srs-final.md` dan `rancangan-backend-final.md` | Fase 8 | Sinkronisasi ketentuan MySQL/InfinityFree |
| Perubahan prototipe oleh pengguna setelah zip acuan | Kapan saja | Terapkan ke Laravel dan catat |

**Keterbatasan yang diterima (bukan tugas migrasi):** cap dan rantang di peramban (hilang bila data peramban dihapus, dapat dimanipulasi, tidak tersinkron antarperangkat); tanpa verifikasi email dan reset kata sandi lewat email (rating dapat dimanipulasi dengan banyak akun, dikurangi throttle dan moderasi); pengguna tidak dapat menghapus akunnya sendiri; konten etape hasil riset berbantuan AI adalah draf.