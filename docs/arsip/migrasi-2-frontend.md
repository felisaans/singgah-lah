# Migrasi Singgah Lah ke Laravel — Sesi 2: FRONTEND (instruksi kerja untuk Claude)

> Dokumen ini untuk **sesi AI Frontend** (dipegang rekan setim pengguna). Sesi lain (Backend) memakai dokumen terpisah. Baca seluruhnya sebelum bertindak, lalu kerjakan fase demi fase.
> Dasar: pemeriksaan zip prototipe `singgah-lah-html-prototype-latest.zip`.
> Status: rencana, belum dijalankan.

## 0. Peran, tujuan, dan aturan main

**Peranmu:** memindahkan **seluruh tampilan** prototipe ke Laravel (Blade, CSS, JS) dan menyambungkannya ke server nyata lewat `api.js`. Sisi server (rute, basis data, autentikasi, endpoint, foto) dikerjakan sesi Backend; jangan menyentuhnya.

**Tujuan produk:** hasil akhir **persis seperti prototipe**: semua tampilan, animasi, teks, perilaku, dan alur fitur. Satu-satunya perbedaan yang diizinkan: akun dan ulasan pindah dari `localStorage` ke server.

**Ketentuan dosen:** hanya **Laravel** yang wajib; basis data dan hosting bebas, yang penting situs berjalan online. Keputusan hosting dan basis data ada di sesi Backend; kamu tidak perlu memutuskannya.

**Aturan main:**

1. **Salin, jangan tulis ulang.** Pindahkan markup, CSS, dan JS prototipe apa adanya. Ubah hanya "titik sambung" di bagian 3.
2. **Jangan memperbaiki, merapikan, atau menambah tampilan.** Ide perbaikan dicatat di akhir laporan, bukan dikerjakan.
3. Patuhi **Kontrak Antarsesi** (bagian 1). **Jangan menyentuh berkas milik Backend** (K1): `app/`, `config/`, `database/`, `routes/`, `tests/`, `.env*`, `public/uploads/`. Bila butuh rute baru atau data baru, sampaikan ke pengguna.
4. **Baca hanya yang diperlukan.** Jangan membaca ulang seluruh HTML besar (`toba.html` 110 KB, dst.); gunakan `grep` dan baca potongan relevan.
5. **Jangan menebak.** Bila ada yang kurang, tanyakan satu pertanyaan singkat, lalu lanjut.
6. Jangan lanjut sebelum uji penerimaan fase lulus. Jangan menyatakan "persis sama" tanpa uji yang mendukung; katakan apa yang belum diuji.
7. Balas dalam bahasa Indonesia. Teks antarmuka tetap dwibahasa (ID/EN) seperti prototipe.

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
| 1 | **Folder `img/` lengkap** dari salinan kerja pengguna | Zip hanya berisi `img/toba-danau.png`, padahal HTML merujuk sekitar 24 berkas lain (Karo 10, Nias 6, proses ulos 8) ditambah gambar yang dirujuk lewat JS di Medan dan Toba. Tanpa ini uji kesamaan tampilan tidak sahih. **Minta sebelum Fase F2.** |
| 2 | **Satu zip acuan beku** | Semua perbandingan memakai satu versi. Bila pengguna mengubah prototipe sesudahnya, terapkan perubahan itu ke Laravel dan catat. |
| 3 | **Kerangka Laravel dari Backend (tonggak M0)** | Butuh `routes/web.php` dengan nama rute K2 dan `SlBoot::build()`. Bila M0 belum ada, minta pengguna menunggu atau mengonfirmasi cabang backend. |

# 3. Inventaris prototipe dan titik sambung

| Berkas | Ukuran | Peran | Tujuan di Laravel |
|---|---|---|---|
| `index.html` | 55 KB | Peta lima etape; 1 `<style>` inline (21 KB), 3 `<script>` inline | `resources/views/index.blade.php` |
| `medan`, `lawang`, `karo`, `toba`, `nias` `.html` | 68, 75, 68, 110, 52 KB | Halaman etape: `body[data-etape]`; head sendiri (font Google), style inline 11 sampai 30 KB, 1 sampai 4 script inline; `<section id="ulasan" data-ulasan="{slug}">` | `resources/views/etape/{slug}.blade.php` |
| `kredit.html` | 4,5 KB | Statis, 16 gambar | `resources/views/kredit.blade.php` |
| `akun.html`, `admin.html`, `galat.html` | 3,3 / 2,2 / 1,7 KB | **Cangkang kosong**; isi digambar `ui.js` menurut `body[data-page]` | view `akun`, `admin`, `errors/403,404,419,429` |
| `shared.css` | 38 KB | Gaya bersama | `public/css/shared.css`, **tidak diubah** |
| `shared.js` | 37 KB | Peta, transisi, paspor, rantang, bahasa, misi, navigasi bab | `public/js/shared.js`, hanya titik sambung |
| `ui.js` | 31 KB | Header akun, ulasan, dialog masuk/daftar, halaman akun/admin/galat | `public/js/ui.js`, hanya titik sambung |
| `app.js` | 13 KB | **Server tiruan `SLAPP`** (localStorage) | Dipakai sementara di F2; **dihapus** di F3, diganti `public/js/api.js` |
| `img/` | 548 KB (1 berkas) | Foto dan ilustrasi | `public/img/` (lengkap, prasyarat 1) |

**Fakta hasil pemeriksaan:**

- Tidak ada token Blade (`{{`, `{!!`, `@if`, `@include`, `@php`, `@csrf`, dst.) di seluruh HTML, CSS, JS, sehingga style dan script inline aman dipindah apa adanya. **Tetap jalankan `grep` ulang** pada zip yang dipakai.
- Header kelima halaman etape identik. Header `index`, serta header `kredit/akun/admin/galat`, masing-masing berbeda sedikit. Layout menyediakan bagian yang diisi per view (`@yield`/`@stack`); jangan memaksa satu header.
- `<head>` tiap halaman etape berbeda (tautan font, `theme-color`, style inline): taruh di `@push('head')`.
- Atribut body per halaman: `data-etape`, `data-mode="siang"` (Lawang), `data-t="sarapan"` (Medan), `data-page` (akun/admin/galat/kredit). Isi lewat `@yield`.
- Urutan skrip di akhir body (wajib): prototipe `app.js`, `shared.js`, `ui.js`, lalu script inline halaman. Di Laravel: `SL_BOOT`, `api.js` (atau `app.js` sementara), `shared.js`, `ui.js`, lalu script inline halaman.
- Font Google dipanggil dari `shared.css` dan head halaman; biarkan.

### 3.1 Tautan halaman dan rute

Di `layouts/app.blade.php`, sisipkan meta CSRF dan `SL_BOOT` persis seperti K3, **sebelum** `api.js`.

Nomor baris mengacu pada zip saat ini dan bisa bergeser; cari dengan `grep`. Catat setiap perubahan agar bisa diaudit dengan `diff`.

| Lokasi | Isi sekarang | Perubahan |
|---|---|---|
| `shared.js` baris 8-12 (`ETAPES[].page`) | `'medan.html'`, dst. | `SL_BOOT.routes.etape[id]` |
| `shared.js` string `MAPHTML` (pin peta) | `href="medan.html"` dst. | Ganti `href` dengan rute etape; atribut `data-go` tidak berubah |
| `shared.js` baris 273, 286, 324 | `'index.html'` | `SL_BOOT.routes.home` |
| `ui.js` baris 18 (`here()`) | nama berkas dari `pathname` | Turunkan dari `pathname` Laravel atau `body[data-page]` |
| `ui.js` baris 42, 43, 95, 253, 264, 272, 273, 308, 309 | `admin.html`, `akun.html`, `index.html`, `kredit.html`, `galat.html?kode=403` | Rute dari `SL_BOOT.routes` |
| Markup HTML (brand, Beranda, tombol kembali, tautan Kredit) | `href="index.html"` dst. | `route()` di Blade |
| Transisi (`shared.js` baris 145, 152) | `sessionStorage 'sl-arrive'` lalu `location.href` | **Tidak diubah** (satu origin) |

### 3.2 `api.js`: server tiruan menjadi server nyata

Tulis `public/js/api.js` yang mendefinisikan `window.SLAPP` dengan **nama metode dan bentuk hasil yang sama** seperti `app.js`, sehingga `ui.js` nyaris tidak berubah. Metode sinkron di prototipe (`me`, `myReview`) dilayani dari data yang sudah ada di halaman; sisanya mengembalikan Promise lewat `fetch`. Header dan bentuk permintaan mengikuti K4 dan K8.

| Metode `SLAPP` | Perilaku |
|---|---|
| `me()` | **Sinkron.** Dari `SL_BOOT.user`; diperbarui setelah masuk, daftar, keluar, ubah nama |
| `myReview(slug)` | **Sinkron.** Dari cache: diisi `SL_BOOT.mine`, lalu dari kunci `mine` pada respons `reviews`. Setelah masuk/daftar lewat dialog, `api.js` mengambil ulasan etape yang sedang dibuka **sebelum** menyelesaikan Promise, agar form langsung terisi tanpa muat ulang |
| `register(d)`, `login(d)` | `POST /register`, `POST /login` (JSON). Sukses `{user, csrf}`; **perbarui meta CSRF dan header** berikutnya |
| `logout()` | `POST /logout` |
| `updateName(name)`, `changePassword(old, new)` | `PUT /akun` `{name}`; `PUT /akun/password` `{old, password}` |
| `reviews(slug, page)` | `GET /etape/{slug}/reviews?page=`; hasil `{average, count, items, has_more}` (simpan `mine` ke cache) |
| `saveReview(slug, d)` | `POST /etape/{slug}/review` multipart. Foto dari UI berupa **data URL** (hasil perkecilan 800 px di `ui.js`); ubah menjadi Blob dan kirim sebagai `photos[]`; `removePhotos` dikirim sebagai `remove_photos[]`. Hasil `{review, summary}`; abaikan `stamp` |
| `adminReviews(f)`, `adminToggle(id)`, `adminDeletePhoto(id)` | `GET /admin/reviews`, `PATCH /admin/reviews/{id}`, `DELETE /admin/review-photos/{id}` |
| `passport()`, `resetDemo()` | **Dibuang.** `shared.js` baris 36: variabel `acc` menjadi `{}`; `ui.js` baris 266: hapus cadangan `A.passport()` |

**Pemetaan galat (K5) ke bentuk prototipe:**

- **Baca dulu** `fail()` di `app.js` dan fungsi `errMsg()` di `ui.js`. Objek yang dilempar `api.js` harus berbentuk persis seperti yang dibuat `fail()`: `{status, kind, errors}`.
- Dari respons HTTP: `status` = status HTTP; `kind` dan `errors` dari badan JSON bila ada.
- Status 500 dengan `kind:"storage"` dipetakan ke bentuk galat penyimpanan yang dipahami `errMsg()` (di prototipe `fail(507, 'storage')`). Pastikan 401, 403, 404, 419, 429 juga menghasilkan perilaku UI yang sama dengan prototipe (419 dan 401: dialog masuk terbuka lagi, isi form dipertahankan).
- Kegagalan jaringan (fetch gagal) dipetakan ke galat umum yang sudah ada di `errMsg()`, tanpa mengarang pesan baru.

### 3.3 Halaman akun, admin, galat

- Ketiganya tetap **cangkang yang digambar `ui.js`** menurut `body[data-page]`, supaya identik. Data dari `api.js`.
- Tamu di `/akun` dan `/admin`: perilaku prototipe dipertahankan (`ui.js` membuka dialog masuk dan mengembalikan ke beranda saat ditutup).
- Galat: prototipe membaca `?kode=` dari URL. View `errors/403,404,419,429` serta rute `galat/{kode}` memakai cangkang galat yang sama dengan `body[data-kode]`; beri `ui.js` cadangan membaca atribut itu bila parameter URL tidak ada.
- **Teks footer prototipe wajib diganti:** "Prototipe. Akun dan ulasan disimpan di peramban ini, bukan di server." (dan teks demo sejenis) di akun/admin/galat dan tempat lain. Cari kata "Prototipe" dan "demo" di semua berkas. Ini satu-satunya perubahan teks yang disengaja.
- Bila `SL_BOOT.photos === false`: sembunyikan pengunggah foto di form ulasan (satu-satunya perubahan `ui.js` tambahan; catat sebagai penyimpangan).
- Ulasan contoh berlabel ("contoh") datang dari server dengan `sample: true`; `ui.js` sudah menampilkan labelnya, jangan diubah.

# 4. Struktur yang menjadi milikmu

```
resources/views/layouts/app.blade.php           (head, header, dialog, meta CSRF, SL_BOOT, skrip)
resources/views/{index,kredit,akun,admin}.blade.php
resources/views/etape/{medan,lawang,karo,toba,nias}.blade.php
resources/views/errors/{403,404,419,429}.blade.php
public/css/shared.css   public/js/{shared,ui,api}.js   public/img/
```

---

# 5. Fase kerja

Tenggat pengguna: **2 Desember 2026**.

### Fase F0: Persiapan
- Jalankan `grep` token Blade pada zip acuan; buat inventaris gambar yang dirujuk HTML dan JS (termasuk yang dirujuk lewat JS di Medan dan Toba); minta `img/` lengkap bila belum ada.
- Pastikan M0 dari Backend (kerangka Laravel dan kontrak dasar) sudah ada.
- **Uji:** daftar gambar terinventaris; kerangka Laravel berjalan di lokal.

### Fase F1: Layout
- Buat `layouts/app.blade.php` (meta CSRF, `SL_BOOT`, `@yield`/`@stack` untuk title, head, atribut body, skrip) dan salin aset ke `public/`.
- **Uji:** halaman kosong yang memakai layout memuat `SL_BOOT` tanpa galat konsol.

### Fase F2: Halaman statis (paritas visual; `app.js` sementara tetap dipakai)
- Buat tujuh view (index, lima etape, kredit) dari potongan prototipe apa adanya; terapkan titik sambung 3.1.
- `app.js` tiruan tetap dimuat sementara agar halaman berjalan penuh (ulasan, akun) sampai F3.
- **Uji:** tampilan, animasi, transisi, misi, paspor, rantang sama dengan prototipe pada 1440 px dan 390 px; tanpa galat konsol; navigasi antar-halaman memakai rute Laravel.

### Fase F3: `api.js` (setelah **M1** dari Backend)
- Tulis `api.js` sesuai 3.2; hapus `app.js` dari layout; terapkan perubahan kecil `shared.js` baris 36 dan `ui.js` baris 266.
- Bila M1 belum ada, tulis dan baca-ulang `api.js` terhadap kontrak; uji integrasi menunggu M1. Contoh `curl` dari Backend dipakai untuk memeriksa bentuk respons.
- **Uji:** alur ulasan (tamu, daftar, masuk, kirim, ubah, foto), akun, dan admin berjalan terhadap server nyata; pesan galat sama dengan prototipe.

### Fase F4: Akun, admin, galat
- View `akun`, `admin`, `errors/*`; ganti teks footer prototipe; cadangan `body[data-kode]`.
- **Uji:** moderasi menyembunyikan ulasan dari daftar publik dan rata-rata tetapi tetap terlihat oleh pemiliknya; non-admin di `/admin` melihat tampilan 403; tampilan 403, 404, 419, 429 sama dengan prototipe.
- **Serah terima:** pesan **M2** ke pengguna.

### Fase F5: Paritas dan audit (M3)
- Setelah pengguna menggabungkan cabang: jalankan seluruh daftar bagian 6 terhadap integrasi penuh; perbaiki selisih sisi tampilan; audit `diff` berkas yang disalin.
- **Uji:** tidak ada selisih terbuka; `diff` hanya menyentuh titik sambung.

### Fase F6: Uji paritas online (M4)
- Setelah Backend merilis: ulangi daftar bagian 6 di alamat online (termasuk gambar, font, dan unggah foto).
- **Uji:** daftar paritas lulus di alamat online.

**Bila waktu mepet:** F0 sampai F2 menghasilkan situs yang terlihat sama. Lalu F4, lalu F3 tanpa foto. Penonaktifan foto mengikuti `SL_BOOT.photos`.

# 6. Daftar uji paritas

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
| Audit berkas | `shared.css` identik; `shared.js` dan `ui.js` berbeda hanya di titik sambung 3.1, 3.2, 3.3; HTML tiap halaman berbeda hanya di tautan, atribut body, dan teks footer |

# 7. Format laporan

Setelah tiap fase: apa yang dikerjakan, uji yang dijalankan dan hasilnya (termasuk yang **belum** diuji), penyimpangan dari paritas atau kontrak, dan pertanyaan terbuka. Pada tonggak M2, tulis juga pesan serah terima singkat untuk sesi Backend.

# 8. Pertanyaan terbuka (tanyakan satu per satu saat relevan)

| Hal | Kapan | Catatan |
|---|---|---|
| Folder `img/` lengkap | F0 | Prasyarat; tanpa itu uji visual tidak sahih |
| Kerangka M0 belum ada | F0 | Minta pengguna menunggu Backend atau menyalin cabang backend |
| Perubahan prototipe oleh pengguna setelah zip acuan | Kapan saja | Terapkan ke Laravel dan catat |
| Kebutuhan rute atau data baru | Kapan saja | Jangan mengubah berkas Backend; sampaikan ke pengguna untuk diteruskan |
| Selisih visual yang tidak dapat dihilangkan | F5 | Catat sebagai penyimpangan terdaftar, jangan ditutupi |

**Keterbatasan yang diterima (bukan tugas):** cap dan rantang di peramban (hilang bila data peramban dihapus, dapat dimanipulasi, tidak tersinkron antarperangkat); konten etape hasil riset berbantuan AI adalah draf.
