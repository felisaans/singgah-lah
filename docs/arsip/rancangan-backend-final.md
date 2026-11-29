# Singgah Lah: Rancangan Backend dan Rencana Migrasi Prototipe ke Laravel (Revisi 3)

> Stack: Laravel + MySQL, hosting InfinityFree. Satu aplikasi Laravel yang merender halaman dengan **Blade**; konten etape statis di view. Autentikasi: **sesi bawaan Laravel** (tanpa Sanctum, tanpa token API).
> Status: draf rancangan, 28 November 2026. **Revisi 3** menyelaraskan backend dengan prototipe terbaru (`update4`): cap paspor kini dari **misi** di sisi peramban, bukan dari rating; masuk/daftar berupa dialog. Belum dijalankan atau diuji.
> Menggantikan draf sebelumnya (konten di database, CRUD admin, React + Sanctum SPA).

---

## 0. Ringkasan perubahan dari draf sebelumnya

| Draf lama | Draf ini |
|---|---|
| 8 tabel konten, `etapes`, `route_segments`, `media` | Dihapus. Konten etape statis di view dan konfigurasi |
| `stamps`, `lunchbox_items`, endpoint `/sync` | Dihapus. **Cap dan rantang di peramban** (`localStorage`); cap didapat lewat misi, tanpa server |
| `suggestions` | Dihapus |
| CRUD admin (Filament / Blade generik) | Diganti halaman moderasi ulasan sederhana |
| React (Vite) + Sanctum SPA | Blade + sesi; endpoint JSON hanya untuk ulasan |
| Tabel: 14 | Tabel aplikasi: **3** (`users`, `reviews`, `review_photos`) |

---

## 0a. Yang berubah di revisi 3 (prototipe terbaru ➜ backend)

| Prototipe terbaru | Dampak pada Laravel |
|---|---|
| Cap = hasil **misi** (`SL.mission(slug, host, 3)` ➜ `SL.earn`), disimpan di `localStorage` `sl-passport` sebagai `{slug: {at, via:'mission'}}`; tanggal paling awal menang; tanpa login | **Tidak ada kode server untuk cap.** Hapus `reviews.stamped_at`, objek `stamp` di respons POST, aturan "cap hanya bila ulasan baru", dan `GET /passport` |
| Rating **tidak** lagi memberi cap; teks UI: "Cap paspor didapat lewat misi" | Ulasan murni fitur ulasan; moderasi tidak memengaruhi apa pun selain tampilan ulasan |
| Masuk/daftar = `<dialog>` di halaman aktif (bukan halaman terpisah); admin tetap di halaman asal, tautan "Moderasi" di header | `/login` dan `/register` menjawab **JSON** untuk permintaan fetch (`Accept: application/json`) dan tetap punya halaman GET cadangan; tanpa redirect khusus admin |
| `ui.js`/`app.js` = server tiruan (`SLAPP`) dengan kontrak yang sama dengan bagian 2 | Ganti `SLAPP` dengan `fetch` ke endpoint nyata (bagian 5) |
| Navigasi bab lengket di tiap etape, bagian "Misi" di Medan, Lawang, Karo, Toba, Nias | Murni Blade/JS; tidak ada endpoint |

**Keputusan:** cap tetap di peramban untuk versi ini (sesuai prototipe dan "tanpa perlu akun"). Konsekuensinya (tidak sinkron antarperangkat, dapat dimanipulasi) dicatat sebagai keterbatasan A7 di SRS. Opsi lanjutan bila waktu ada: `POST /passport/sync` yang menggabungkan cap lokal ke akun (kolom JSON `users.passport`, tanggal paling awal menang). Tidak dikerjakan sekarang.

---

## 1. ERD

Bisa dirender di GitHub, VS Code (ekstensi Mermaid), atau mermaid.live.

```mermaid
erDiagram
    USERS ||--o{ REVIEWS : "menulis"
    REVIEWS ||--o{ REVIEW_PHOTOS : "memiliki"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin | user"
        timestamps ts
    }
    REVIEWS {
        bigint id PK
        bigint user_id FK
        string etape_slug "medan | lawang | karo | toba | nias"
        tinyint rating "1-5"
        text comment "nullable"
        boolean is_hidden "default false"
        timestamps ts
    }
    REVIEW_PHOTOS {
        bigint id PK
        bigint review_id FK
        string path
        timestamps ts
    }
```

### Catatan rancangan
- **Cap tidak ada di basis data.** Cap lahir dari misi dan disimpan di peramban (`sl-passport`). Server tidak mengetahui dan tidak memvalidasi cap.
- **Unique:** `reviews (user_id, etape_slug)` menegakkan satu rating per etape per pengguna.
- **`etape_slug` berupa string**, bukan foreign key. Daftar lima etape disimpan di `config/etapes.php` (slug, nama, urutan) dan dipakai untuk validasi.
- **Moderasi memakai `is_hidden`**, bukan hapus, agar bisa dipulihkan dan ada jejaknya.
- **Indeks:** tambah indeks `reviews (etape_slug, is_hidden)` untuk menghitung rata-rata dan daftar ulasan.
- **Batas 4 foto** ditegakkan di validasi aplikasi, bukan di database.
- **Cascade:** menghapus pengguna menghapus ulasan dan fotonya. Berkas foto dihapus lewat kode.
- **Migrasi bawaan Laravel** yang tidak dipakai (reset kata sandi, antrian, cache) dibuang. Tabel sesi boleh tetap atau sesi berbasis berkas.
- **Rantang dan cap** tidak di database; tetap di `localStorage` peramban.
- **Foto:** `public/uploads/reviews/`, nama berkas acak, karena `storage:link` tidak tersedia di hosting.

---

## 2. Daftar endpoint

Semua endpoint ada di `web.php` (sesi + CSRF). Respons JSON hanya untuk endpoint ulasan.

### Halaman (Blade)
| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/` | Publik | Halaman indeks (peta etape) |
| GET | `/etape/{slug}` | Publik | Halaman etape statis (termasuk misi dan navigasi bab); membawa data sesi (nama, peran) untuk header |
| GET | `/kredit` | Publik | Halaman kredit (statis) |

`{slug}` dibatasi ke lima etape; selain itu 404.

### Autentikasi dan akun
| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/register` | Tamu, throttle | Daftar (nama, email, kata sandi). Untuk fetch: 201 JSON `{user, csrf}` atau 422 `{errors}`. GET `/register` = halaman cadangan tanpa JS |
| POST | `/login` | Tamu, throttle | Masuk. Untuk fetch: 200 JSON `{user, csrf}` atau 422/429; dialog menutup dan pengguna **tetap di halaman asal** (admin juga; tautan "Moderasi" muncul di header). GET `/login` = halaman cadangan; bila dipakai, kembali ke path internal (aturan 10) |
| POST | `/logout` | Login | Keluar |
| GET/PUT | `/akun` | Login | Lihat dan ubah nama |
| PUT | `/akun/password` | Login | Ganti kata sandi (wajib kata sandi lama) |

**Token CSRF berganti setelah login/daftar** (sesi diregenerasi). Respons membawa `csrf` baru; `shared.js` memperbarui meta CSRF agar POST ulasan berikutnya tidak 419.

Tanpa verifikasi email dan tanpa reset kata sandi lewat email, karena email di InfinityFree tidak bisa diandalkan.

### Rating dan ulasan
| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/etape/{slug}/reviews?page=` | Publik | JSON: rata-rata, jumlah, ulasan tidak tersembunyi (dipaginasi) beserta foto |
| POST | `/etape/{slug}/review` | Login, throttle | Buat atau ubah ulasan milik sendiri (upsert). Isi: `rating`, `comment`, `photos[]` baru, `remove_photos[]` |

Respons POST berisi ulasan terbaru dan ringkasan baru:

```json
{
  "review": { "rating": 5, "comment": "...", "photos": ["..."] },
  "summary": { "average": 4.6, "count": 12 }
}
```

Tidak ada animasi stempel dari ulasan; stempel hanya dari misi (sisi peramban).

### Admin
| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/admin` | Admin | Daftar ulasan, filter per etape dan status tersembunyi |
| PATCH | `/admin/reviews/{id}` | Admin | Sembunyikan atau tampilkan ulasan |
| DELETE | `/admin/review-photos/{id}` | Admin | Hapus satu foto |
| GET/PATCH | `/admin/users` | Admin (opsional) | Lihat pengguna, ubah peran, set kata sandi sementara |

### Sengaja tidak dibuat
- `GET /passport`, `POST /passport/sync`: cap di peramban (lihat bagian 0a).
- Hapus ulasan oleh pengguna: agar ringkasan rating stabil. Pengguna dapat mengosongkan komentar dan foto lewat ubah ulasan.
- Endpoint konten etape (`/etapes/...`): konten statis.
- Hapus akun oleh pengguna: dicatat sebagai keterbatasan (tidak ada fitur hapus akun).

### Halaman galat
Buat tampilan Blade sederhana bergaya roadbook untuk 403, 404, 419 (sesi habis, pesan "masuk kembali"), dan 429 (terlalu banyak percobaan).

---

## 3. Aturan bisnis yang perlu dipegang

1. Hanya pengguna login yang dapat mengirim ulasan; tamu diarahkan masuk lalu kembali ke etape yang sama.
2. `etape_slug` harus salah satu dari lima etape di `config/etapes.php`.
3. Satu pengguna hanya memiliki satu ulasan per etape. Pengiriman kedua mengubah ulasan yang ada. Bila pengiriman ganda bersamaan melanggar constraint unik, tangkap pengecualiannya dan perlakukan sebagai ubah ulasan (bukan error).
4. **Cap tidak ditangani server.** Ulasan dan cap sepenuhnya terpisah.
5. Ulasan dan foto disimpan dalam satu transaksi. Bila gagal, tidak ada baris tersimpan dan berkas foto yang sudah tertulis dihapus.
6. Ulasan tersembunyi tidak muncul di daftar publik maupun rata-rata. Pemiliknya tetap melihat ulasannya sendiri.
7. Hanya `role = admin` yang dapat mengakses `/admin`. Pendaftaran selalu menghasilkan peran `user`. Admin pertama dibuat lewat seeder.
8. Admin tidak dapat menurunkan perannya sendiri.
9. Pengguna hanya dapat mengubah ulasannya sendiri (data diambil lewat relasi akun yang login, tanpa Policy).
10. **Pengalihan setelah login/daftar** hanya ke path internal: gunakan `redirect()->intended()` atau parameter `next` yang divalidasi harus berawalan `/etape/{slug}` dengan slug sah. Nilai lain diabaikan dan pengguna dikirim ke `/`. Ini mencegah open redirect.

### Validasi ulasan
| Kolom | Aturan |
|---|---|
| `rating` | wajib, bilangan bulat 1–5 |
| `comment` | opsional, teks, maks. ±1000 karakter |
| `photos[]` | opsional, jumlah foto lama + baru maks. 4; tiap berkas JPG/PNG/WebP, maks. ±2 MB |
| `remove_photos[]` | opsional, hanya id foto milik ulasan itu |

Aturan keamanan tambahan: `role` tidak masuk `$fillable`; teks ulasan dirender sebagai teks biasa (Blade meng-escape, JavaScript memakai `textContent`, bukan `innerHTML`); nama berkas foto acak dan jenisnya diverifikasi dari isi berkas.

### Penanganan foto (keputusan)
1. Setiap foto yang lolos validasi **diproses ulang dengan GD**: dibaca, diperkecil (sisi terpanjang ±1000 px), lalu disimpan ulang sebagai JPEG atau WebP dengan nama acak. Ini menghapus EXIF (lokasi) dan payload yang disisipkan.
2. **Bila ekstensi GD tidak tersedia, unggah foto dinonaktifkan** (form hanya menampilkan rating dan komentar). Tidak ada fallback resize di peramban karena bisa dilewati.
3. `public/uploads/.htaccess` mematikan eksekusi skrip: `RemoveHandler .php .phtml` dan `php_flag engine off` (bila diizinkan hosting), serta hanya melayani berkas gambar.
4. Berkas yang sudah tertulis dihapus bila transaksi gagal.

---

## 4. Alur utama: misi (peramban) dan ulasan (server)

**Cap (tanpa server):**
1. Pengunjung singgah ke etape. Saat tiba, panel paspor dan rantang terbuka sekilas lalu menutup.
2. Pengunjung memainkan misi etape; 3 keberhasilan memanggil `SL.earn(slug)`.
3. `earn` menyimpan cap pertama saja ke `sl-passport`, lalu memutar upacara stempel dan memperbarui panel paspor.

**Ulasan (server):**
1. Pengunjung membuka `#ulasan` dan membaca rata-rata serta ulasan lain (`GET /etape/{slug}/reviews`).
2. Tamu menekan "Masuk untuk memberi rating"; dialog masuk/daftar terbuka di halaman yang sama. Setelah berhasil, form rating muncul tanpa memuat ulang halaman.
3. Pengguna memilih bintang 1–5 (wajib), menulis komentar (opsional), melampirkan 0–4 foto (opsional), lalu kirim. Tombol dikunci selama pengiriman.
4. Server memvalidasi dan menyimpan ulasan dan foto dalam satu transaksi (upsert).
5. Antarmuka memperbarui rata-rata dan daftar ulasan.
6. Kunjungan berikutnya: form terisi ulasan sebelumnya.

Kasus gagal: validasi gagal (pesan per kolom, isi form dipertahankan); sesi habis/419 (dialog masuk terbuka lagi, isi form dipertahankan); gagal di tengah penyimpanan (transaksi dibatalkan).

---

## 5. Struktur implementasi Laravel

- **Model:** `User`, `Review`, `ReviewPhoto`.
  - `User hasMany Review`; `Review belongsTo User`, `Review hasMany ReviewPhoto`.
- **Controller:** `EtapeController` (tampil + daftar ulasan JSON), `ReviewController@store`, `AccountController`, controller auth, `Admin\ReviewController`, `Admin\UserController` (opsional).
- **Form Request:** `StoreReviewRequest` (aturan validasi di bagian 3).
- **Middleware:** `auth`, `guest`, `throttle` (login, daftar, kirim ulasan), dan satu `admin` (403 bila `role` bukan admin).
- **View:** `layouts/app` (CSS, `shared.js`, `ui.js`, meta CSRF, tombol paspor, panel, dialog masuk/daftar), lima view etape berisi konten statis (termasuk misi dan `<nav class="chap">`), satu partial `partials/reviews` dipakai semua etape, halaman auth, akun, admin.
- **Config:** `config/etapes.php`.
- **Seeder:** akun admin (kredensial dari `.env`).

### Rencana migrasi prototipe ➜ Laravel (berkas demi berkas)
| Berkas prototipe | Menjadi | Perubahan |
|---|---|---|
| `index/medan/lawang/karo/toba/nias/kredit.html` | `resources/views/*.blade.php` di bawah `layouts/app` | Pindahkan apa adanya; tautan `medan.html` ➜ `route('etape','medan')`; tambah `@csrf` meta; `#ulasan` tetap diisi `ui.js` |
| `akun.html`, `admin.html`, `galat.html` | view `akun`, `admin.*`, `errors.403/404/419/429` | Data dari controller (bukan localStorage); admin berupa tabel Blade + `fetch` PATCH |
| `shared.css`, `shared.js` | `public/css`, `public/js` | **Tidak berubah.** Misi, cap (`sl-passport`), rantang, peta, navigasi bab tetap di peramban |
| `app.js` (`SLAPP`) | **Dihapus** | Digantikan endpoint nyata |
| `ui.js` | `public/js/ui.js` | Ganti panggilan `SLAPP.*` dengan `fetch` ke endpoint bagian 2; perbarui meta CSRF dari respons login/daftar; teks ulasan tetap lewat `textContent` |
| `localStorage` `sl-users/session/seq/seeded` | Dibuang | Hanya milik server tiruan |
| Ulasan "contoh" (sampel) | Seeder opsional dengan tanda `sample` di UI atau dihapus | Putuskan bersama frontend |

Pemetaan kontrak `SLAPP` ➜ HTTP: `register` ➜ `POST /register`; `login` ➜ `POST /login`; `logout` ➜ `POST /logout`; `me` ➜ data sesi disematkan Blade (tanpa endpoint); `updateName`, `changePassword` ➜ `PUT /akun`, `PUT /akun/password`; `reviews(slug,page)` ➜ `GET /etape/{slug}/reviews`; `myReview` ➜ disematkan Blade atau bagian respons `reviews` untuk pengguna login; `saveReview` ➜ `POST /etape/{slug}/review`; `adminReviews`, `adminToggle`, `adminDeletePhoto` ➜ `GET /admin`, `PATCH /admin/reviews/{id}`, `DELETE /admin/review-photos/{id}`; `passport` dan `resetDemo` ➜ dibuang (cap di peramban; reset hanya untuk demo).

---

## 5a. Konfigurasi `.env` untuk hosting
- `SESSION_DRIVER=file` dan `CACHE_STORE=file`. Throttle memakai cache, jadi tanpa ini ia error karena tabel cache sudah dibuang. Pastikan `storage/framework/{sessions,cache}` dan `bootstrap/cache` dapat ditulis.
- `APP_DEBUG=false` di produksi; `APP_KEY` dibuat lokal.
- Kredensial admin (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) hanya ada di `.env`, tidak di-commit. Seeder menjalankan `Hash::make` secara lokal; basis data hasilnya diimpor ke hosting.

---

## 6. Hal yang perlu diwaspadai

- **XSS:** `shared.js` memakai `innerHTML` di banyak tempat; teks ulasan dari pengguna harus dirender dengan `textContent`.
- **Foto ponsel membawa metadata lokasi (EXIF):** diproses ulang dengan GD; bila GD tidak ada, unggah foto dinonaktifkan (lihat "Penanganan foto"). Cek GD, `post_max_size`, dan `upload_max_filesize` saat uji hosting.
- **Proteksi bot InfinityFree** dapat mengganggu `fetch`/POST. Karena itu uji hosting dikerjakan paling awal (bagian 8, langkah 1), termasuk POST multipart dari peramban.
- **Akun palsu:** tanpa verifikasi email, rating dapat dimanipulasi dengan banyak akun. Diterima sebagai keterbatasan; dikurangi dengan `throttle` dan moderasi.
- **Nama publik:** nama akun tampil di ulasan; beri petunjuk di form daftar bahwa nama panggilan diperbolehkan.

---

## 7. Yang perlu disepakati dengan frontend

- Format respons ulasan (bagian 2) dan nama field sebagai kontrak.
- Letak bagian Rating & Ulasan di tiap artefak etape dan gayanya (satu partial, tinta mengikuti etape).
- Bentuk respons login/daftar untuk dialog (`{user, csrf}` dan `{errors}`), termasuk pembaruan token CSRF.
- Tidak ada lagi kontrak cap dari server; progres paspor sepenuhnya urusan frontend.

---

## 8. Langkah berikutnya

1. Mulai Migrasi (`users` + role, `reviews`, `review_photos`), `config/etapes.php`, seeder admin
2. Autentikasi, akun, middleware `admin`, `throttle`
3. Konversi 6 halaman prototipe ke Blade dengan layout bersama
4. Fitur ulasan (partial, endpoint, validasi, foto); sambungkan `ui.js` ke endpoint nyata (paspor dan misi tidak diubah)
5. Halaman moderasi admin
6. Tabel black box testing dan pembaruan dokumen RPL (activity diagram, class diagram, DFD)

**Prioritas bila waktu mepet (deadline 2 Des):** urutan 1 → 2 → 3 → 5 (rating dan ulasan, tanpa foto) → 6 (moderasi) → 4 → foto. Foto ulasan, kelola pengguna (`/admin/users`), dan audio dipangkas lebih dulu.
