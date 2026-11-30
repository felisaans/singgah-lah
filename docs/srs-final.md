# Spesifikasi Kebutuhan Perangkat Lunak (SRS)

## Singgah Lah — Discover the Stories, Places & Flavors of North Sumatra

| | |
|---|---|
| Versi | 0.4 (draf, revisi dari 0.3) |
| Tanggal | 28 November 2026 |
| Mata kuliah | Rekayasa Perangkat Lunak 2 |
| Penyusun | (isi nama kelompok) |

> Draf. Format menyesuaikan ketentuan dosen jika ada. Bagian bertanda **[ISI]** perlu dilengkapi tim.
> **Perubahan v0.4 (dari v0.3):** cap paspor kini diperoleh lewat **misi mini-game di tiap etape**, tanpa login dan tanpa rating; cap tersimpan di peramban. Form masuk/daftar menjadi dialog di halaman yang sedang dibuka. Rinciannya di Lampiran C.
> **Perubahan v0.3 (dari v0.2):** penguatan keamanan unggah foto, aturan pengalihan, halaman galat, perbaikan diagram use case, dan asumsi baru A5–A6. Rinciannya di Lampiran A.
> **Perubahan utama dari v0.1:** konten etape menjadi statis (tanpa CRUD); database hanya menyimpan akun dan data interaksi; cap paspor diperoleh setelah pengguna login dan memberi rating; ditambah fitur rating, ulasan, dan foto ulasan; peran Admin menjadi moderator ulasan. Daftar lengkap ada di Lampiran A.

---

## 1. Pendahuluan

### 1.1 Tujuan dokumen
Dokumen ini menjelaskan kebutuhan fungsional dan non-fungsional aplikasi web **Singgah Lah** sebagai acuan perancangan, pengembangan, dan pengujian oleh anggota tim.

### 1.2 Lingkup produk
Singgah Lah adalah situs eksplorasi kuliner dan budaya Sumatera Utara yang dibingkai sebagai *roadbook* digital. Pengunjung menelusuri **lima etape** berurutan (Medan, Bukit Lawang, Tanah Karo, Danau Toba, Nias). Setiap etape menyajikan sapaan lokal, kuliner, budaya dan tradisi, sejarah, tempat menarik, cerita unik, dan kosakata, dalam dua bahasa (Indonesia dan Inggris). Seluruh konten etape bersifat **statis** dan dikelola lewat kode.

Pengguna terdaftar dapat memberi **rating** (1–5) pada setiap etape, dengan **ulasan** dan **1–4 foto** secara opsional. Terpisah dari rating, setiap etape punya satu **misi** (mini-game singkat); menyelesaikannya memberi **cap paspor**, tanpa perlu akun. Admin memoderasi ulasan.

Yang **tidak** termasuk lingkup: CRUD atau sistem manajemen konten etape, pemesanan tiket/hotel, pembayaran, peta navigasi real-time, aplikasi seluler native, verifikasi email, dan pemulihan kata sandi lewat email.

### 1.3 Definisi dan istilah
| Istilah | Arti |
|---|---|
| Etape | Satu daerah dalam perjalanan (Medan, Bukit Lawang, Tanah Karo, Danau Toba, Nias) |
| Artefak | Tampilan cetak khas tiap etape (kartu menu, buku catatan lapangan, dst.) |
| Paspor | Kumpulan cap etape milik pengunjung di peramban yang dipakai (tamu maupun pengguna) |
| Misi | Mini-game singkat di tiap etape; keberhasilan 3 kali memberi cap etape itu |
| Cap | Stempel etape; diperoleh setelah misi etape itu selesai |
| Rating | Nilai bintang 1–5 untuk satu etape |
| Ulasan | Rating beserta komentar dan foto opsional; satu ulasan per pengguna per etape |
| Rantang | Kumpulan makanan yang disimpan pengunjung, tersimpan di peramban |
| Tamu | Pengunjung tanpa akun |
| Moderasi | Menyembunyikan ulasan atau menghapus foto yang tidak pantas oleh Admin |

### 1.4 Referensi
- Dokumen konteks proyek: `singgah-lah-konteks-proyek.md`
- Rancangan backend (revisi): `rancangan-backend-erd-endpoint.md`
- Struktur pengumpulan RPL 2: folder `01_Analisis_Kebutuhan` sampai `07_Laporan_Akhir` (ketentuan kelas)

---

## 2. Deskripsi Umum

### 2.1 Perspektif produk
Aplikasi web berbasis **satu aplikasi Laravel** yang merender halaman dengan **Blade** (konten etape tertanam di view) dan melayani sejumlah endpoint JSON kecil untuk ulasan. Autentikasi memakai sesi bawaan Laravel. Basis data MySQL. Di-hosting di InfinityFree (`singgah-lah.ct.ws`).

### 2.2 Fungsi utama
1. Penjelajahan etape dan konten dwibahasa (statis)
2. Transisi perjalanan antar-etape
3. Rantang (tersimpan di peramban)
4. Akun pengguna sederhana (daftar, masuk, keluar, kelola akun)
5. Rating, ulasan, dan foto ulasan pada setiap etape
6. Paspor: cap diperoleh lewat misi etape (tanpa login, tersimpan di peramban)
7. Moderasi ulasan oleh Admin

### 2.3 Karakteristik pengguna
| Aktor | Deskripsi | Keahlian teknis |
|---|---|---|
| **Pengunjung (Tamu)** | Siapa pun yang membuka situs tanpa masuk; dapat membaca konten dan ulasan, bermain misi, dan mendapat cap | Umum |
| **Pengguna terdaftar** | Pengunjung yang membuat akun; mewarisi kemampuan tamu, dapat memberi rating dan ulasan | Umum |
| **Admin** | Anggota tim; memoderasi ulasan dan (opsional) mengelola pengguna | Dasar |

### 2.4 Batasan
| Batasan | Dampak |
|---|---|
| Hosting gratis InfinityFree (PHP + MySQL; tanpa Node, tanpa SSH, tanpa Composer di server) | Migrasi dijalankan lokal dan basis data diimpor lewat phpMyAdmin; `vendor` diunggah dari lokal |
| PHP 8.4.28, memory limit 512 MB, upload maks. 20 MB, waktu eksekusi 60 detik | Foto ulasan dibatasi jenis dan ukurannya; ketersediaan ekstensi GD dan batas `post_max_size` dicek saat uji hosting |
| Tanpa antrian/cron; email tidak andal | Tanpa verifikasi email dan tanpa reset kata sandi lewat email |
| Throttle dan sesi memerlukan penyimpanan | Sesi dan cache memakai driver berkas (`file`), bukan basis data |
| Tanpa `storage:link` | Foto ulasan disimpan di `public/uploads/reviews` |
| Waktu pengembangan ±1 minggu, 2 anggota (1 backend, 1 frontend/UI-UX) | Lingkup dibatasi pada fitur inti |
| Konten etape bersumber dari riset berbantuan AI | Konten ditandai sumber dan tingkat keyakinannya di dalam tampilan; perlu dicek ulang sebelum rilis |

### 2.5 Asumsi dan ketergantungan
- Pengguna memakai peramban modern (Chrome, Firefox, Edge, Safari versi terkini) pada desktop atau ponsel.
- Foto etape dapat berasal dari berkas lokal atau URL eksternal sehingga perlu *fallback*.
- **A1.** Satu pengguna hanya memiliki satu ulasan per etape. Ulasan dapat diubah, tetapi ratingnya tidak dapat dihapus oleh pengguna (menjaga ringkasan rating tetap stabil dan alur sederhana).
- **A2.** Rantang tetap tersimpan di peramban (tidak masuk basis data).
- **A3.** Fitur kirim masukan/koreksi konten dari v0.1 tidak dilanjutkan.
- **A4.** Rating dan ulasan tampil publik (tamu dapat membaca; hanya pengguna login yang dapat menulis).
- **A5.** Pengguna tidak dapat menghapus akunnya sendiri (keterbatasan yang diterima).
- **A7.** Cap paspor dan rantang disimpan di peramban (`localStorage`): tidak tersinkron antarperangkat, hilang bila data peramban dihapus, dan dapat dimanipulasi pengguna. Diterima untuk versi ini; sinkronisasi ke akun adalah pengembangan lanjutan.
- **A6.** Unggah foto ulasan hanya aktif bila ekstensi GD tersedia di server; bila tidak, ulasan hanya berisi rating dan komentar.

---

## 3. Kebutuhan Fungsional

Prioritas: **W** = wajib, **P** = penting, **O** = opsional/jika waktu cukup.

### 3.1 Penjelajahan konten (Tamu dan semua pengguna)
| ID | Kebutuhan | UC | Prioritas |
|---|---|---|---|
| FR-01 | Sistem menampilkan peta/daftar etape berurutan beserta identitasnya | UC-01 | W |
| FR-02 | Sistem menampilkan detail etape: sapaan, kuliner, budaya, sejarah, tempat, cerita, kosakata | UC-02 | W |
| FR-03 | Sistem menyediakan pengalih bahasa Indonesia/Inggris; bila teks Inggris kosong, tampil teks Indonesia | UC-03 | W |
| FR-04 | Sistem menampilkan transisi kendaraan saat berpindah antar-etape, dengan tombol lewati dan menghormati pengaturan *reduced motion* | UC-08 | W |
| FR-05 | Sistem menampilkan segmen rute antar-etape (moda, durasi, kondisi, peringatan musim) | UC-04 | P |
| FR-06 | Sistem menampilkan label status halal pada kuliner (halal, non-halal, bervariasi, belum diketahui) | UC-02 | W |
| FR-07 | Sistem menampilkan tingkat keyakinan dan sumber pada konten | UC-02 | P |
| FR-08 | Sistem memutar audio sapaan/kosakata bila tersedia | UC-05 | O |
| FR-09 | Sistem menampilkan halaman Kredit foto dan sumber | UC-07 | P |
| FR-10 | Sistem menampilkan penanda bulan terbaik berkunjung per etape | UC-02 | O |

### 3.2 Paspor dan rantang
| ID | Kebutuhan | UC | Prioritas |
|---|---|---|---|
| FR-11 | Pengunjung dapat menyimpan makanan ke rantang dan menghapusnya; data tersimpan di peramban | UC-06 | P |
| FR-12 | Setiap kali pengunjung tiba di etape, sistem menampilkan panel paspor dan rantang sekilas (tanpa memberi cap otomatis) | UC-08 | W |
| FR-13 | Sistem menampilkan progres paspor di peramban (etape yang sudah/belum dicap dan tanggalnya) untuk tamu maupun pengguna; slot kosong mengajak menyelesaikan misi | UC-08, UC-16 | P |

### 3.3 Akun
| ID | Kebutuhan | UC | Prioritas |
|---|---|---|---|
| FR-14 | Pengunjung dapat mendaftar dengan nama, email, dan kata sandi | UC-10 | W |
| FR-15 | Pengguna dapat masuk dan keluar | UC-11, UC-12 | W |
| FR-16 | Sistem menyimpan kata sandi dalam bentuk hash | UC-10 | W |
| FR-17 | Sistem membatasi akses berdasarkan peran (admin/pengguna) | UC-14–18 | W |
| FR-18 | Pengguna dapat mengubah nama dan mengganti kata sandi (wajib memasukkan kata sandi lama) | UC-13 | P |

### 3.4 Rating, ulasan, misi, dan cap
| ID | Kebutuhan | UC | Prioritas |
|---|---|---|---|
| FR-19 | Pengguna yang login dapat memberi rating 1–5 pada etape; fitur tersedia di setiap halaman etape | UC-14 | W |
| FR-20 | Pengguna dapat menambahkan ulasan teks (opsional) pada rating | UC-14 | P |
| FR-21 | Pengguna dapat melampirkan 1–4 foto (opsional) pada ulasan; sistem memproses ulang tiap foto (perkecil, simpan ulang) dan menonaktifkan fitur ini bila GD tidak tersedia | UC-14 | P |
| FR-22 | Pengguna dapat mengubah rating, komentar, dan foto miliknya; pengguna tidak dapat menghapus rating | UC-15 | P |
| FR-23 | Sistem menampilkan rata-rata rating, jumlah ulasan, dan daftar ulasan yang tidak disembunyikan pada tiap etape | UC-09 | P |
| FR-24 | Setiap etape menyediakan satu misi; setelah 3 keberhasilan, sistem memberi cap etape itu (satu cap per etape, idempoten; tanggal paling awal dipertahankan), menyimpannya di peramban, lalu memutar upacara stempel. Tanpa login | UC-16 | W |
| FR-25 | Tamu yang membuka form rating diminta masuk atau mendaftar lewat dialog di halaman yang sama (tanpa pindah halaman); setelah berhasil, form rating langsung dapat dipakai | UC-14 | W |
| FR-30 | Sistem menampilkan navigasi bab lengket di bagian atas tiap halaman etape untuk melompat antarbagian | UC-02 | P |

### 3.5 Moderasi (Admin)
| ID | Kebutuhan | UC | Prioritas |
|---|---|---|---|
| FR-26 | Admin dapat melihat daftar ulasan (dapat difilter per etape dan status) serta menyembunyikan atau menampilkannya kembali | UC-17 | P |
| FR-27 | Admin dapat menghapus foto pada ulasan | UC-17 | P |
| FR-28 | Admin dapat melihat daftar pengguna, mengubah peran, dan menetapkan kata sandi sementara | UC-18 | O |

### 3.6 Halaman galat
| ID | Kebutuhan | UC | Prioritas |
|---|---|---|---|
| FR-29 | Sistem menampilkan halaman galat bergaya roadbook untuk 403, 404, 419 (sesi habis, ajakan masuk kembali), dan 429 (terlalu banyak percobaan) | UC-11, UC-14 | P |

---

## 4. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Kinerja | Foto etape dioptimalkan (WebP/AVIF, ±800 px) dan dimuat *lazy*; foto ulasan diperkecil (±1000 px); animasi tidak memblokir interaksi |
| NFR-02 | Kinerja | Kepadatan partikel transisi diturunkan pada layar kecil |
| NFR-03 | Kegunaan | Antarmuka responsif untuk ponsel dan desktop |
| NFR-04 | Kegunaan | Seluruh antarmuka dan konten etape tersedia dalam dua bahasa, dengan istilah lokal tidak diterjemahkan |
| NFR-05 | Aksesibilitas | Mendukung `prefers-reduced-motion`, kontras teks memadai di atas tekstur kertas, form rating dan paspor dapat dioperasikan dengan papan ketik |
| NFR-06 | Keandalan | Bila gambar gagal dimuat, tampil *fallback* tanpa merusak tata letak |
| NFR-07 | Keamanan | Kata sandi di-hash; proteksi CSRF; validasi input di sisi server; pembatasan akses admin berbasis peran; pembatasan laju (*throttle*) pada login, pendaftaran, dan pengiriman ulasan; kolom `role` tidak dapat diisi dari input pengguna; pengalihan setelah masuk atau daftar hanya ke path internal yang sah (mencegah open redirect) |
| NFR-08 | Keamanan | Foto ulasan dibatasi jenis (JPG, PNG, WebP, diverifikasi dari isi berkas) dan ukuran (±2 MB per berkas, maks. 4 berkas), disimpan ulang lewat GD dengan nama acak; folder unggahan tidak mengeksekusi skrip |
| NFR-09 | Keamanan | Teks ulasan selalu ditampilkan sebagai teks biasa (di-escape), termasuk saat dirender oleh JavaScript, untuk mencegah XSS |
| NFR-10 | Privasi | Metadata lokasi (EXIF) pada foto ulasan selalu dihapus karena foto diproses ulang; bila GD tidak tersedia, unggah foto dinonaktifkan; nama akun tampil publik pada ulasan sehingga form daftar memberi petunjuk bahwa nama panggilan diperbolehkan |
| NFR-11 | Portabilitas | Basis data dapat diekspor/diimpor sebagai berkas SQL; aplikasi dapat dijalankan lokal |
| NFR-12 | Integritas konten | Konten etape memuat sumber dan tingkat keyakinan; konten yang belum terverifikasi ditandai |
| NFR-13 | Keterpeliharaan | Konten etape dikelola di berkas view dan konfigurasi (bukan di basis data) sehingga perubahan konten melalui perubahan kode |
| NFR-14 | Kompatibilitas | Berjalan di PHP 8.4 dan MySQL pada hosting InfinityFree |
| NFR-15 | Sensitivitas budaya | Konten yang bersifat adat/sakral memuat catatan sensitivitas bila tersedia |

**Keterbatasan yang diterima:** tanpa verifikasi email, rating dapat dimanipulasi dengan banyak akun. Untuk lingkup proyek ini risiko dikurangi dengan *throttle* dan moderasi Admin.

---

## 5. Model Use Case

### 5.1 Diagram use case (PlantUML)
Render lewat plantuml.com/plantuml atau ekstensi PlantUML di VS Code. Aktor "Pengunjung" adalah aktor abstrak (Tamu dan Pengguna Terdaftar mewarisinya), sehingga pengguna login tidak ikut memiliki UC-10 dan UC-11. Diagram ini belum pernah dirender oleh penyusun; periksa hasilnya.

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle

actor "Pengunjung" as Pengunjung
actor "Tamu" as Tamu
actor "Pengguna Terdaftar" as User
actor "Admin" as Admin
Tamu --|> Pengunjung
User --|> Pengunjung

rectangle "Singgah Lah" {
  usecase "UC-01 Menjelajahi Peta Etape" as UC01
  usecase "UC-02 Melihat Detail Etape" as UC02
  usecase "UC-03 Mengganti Bahasa" as UC03
  usecase "UC-04 Melihat Rute" as UC04
  usecase "UC-05 Memutar Audio" as UC05
  usecase "UC-06 Mengelola Rantang (Peramban)" as UC06
  usecase "UC-07 Melihat Kredit" as UC07
  usecase "UC-08 Berpindah Antar-Etape" as UC08
  usecase "UC-09 Melihat Rating & Ulasan" as UC09
  usecase "UC-10 Mendaftar" as UC10
  usecase "UC-11 Masuk" as UC11

  usecase "UC-12 Keluar" as UC12
  usecase "UC-13 Mengelola Akun" as UC13
  usecase "UC-14 Memberi Rating & Ulasan" as UC14
  usecase "UC-15 Mengubah Ulasan Sendiri" as UC15
  usecase "UC-16 Menyelesaikan Misi & Cap Paspor" as UC16

  usecase "UC-17 Moderasi Ulasan" as UC17
  usecase "UC-18 Kelola Pengguna" as UC18
}

Pengunjung --> UC01
Pengunjung --> UC02
Pengunjung --> UC03
Pengunjung --> UC04
Pengunjung --> UC05
Pengunjung --> UC06
Pengunjung --> UC07
Pengunjung --> UC09
Pengunjung --> UC16

Tamu --> UC10
Tamu --> UC11

User --> UC12
User --> UC13
User --> UC14
User --> UC15

Admin --> UC09
Admin --> UC11
Admin --> UC12
Admin --> UC17
Admin --> UC18

UC02 ..> UC08 : <<include>>
UC14 ..> UC11 : <<include>>
@enduml
```

### 5.2 Daftar use case
| ID | Nama | Aktor | Ringkasan |
|---|---|---|---|
| UC-01 | Menjelajahi peta etape | Tamu, Pengguna | Melihat lima etape dan memilih salah satu |
| UC-02 | Melihat detail etape | Tamu, Pengguna | Membuka artefak etape dan membaca kategori konten statis |
| UC-03 | Mengganti bahasa | Tamu, Pengguna | Beralih antara Indonesia dan Inggris |
| UC-04 | Melihat rute | Tamu, Pengguna | Melihat segmen rute antar-etape |
| UC-05 | Memutar audio | Tamu, Pengguna | Mendengar sapaan/kosakata |
| UC-06 | Mengelola rantang | Tamu, Pengguna | Menambah/menghapus makanan; tersimpan di peramban |
| UC-07 | Melihat kredit | Tamu, Pengguna | Melihat sumber dan kredit foto |
| UC-08 | Berpindah antar-etape | Tamu, Pengguna | Memicu transisi kendaraan, tiba di etape, panel paspor tampil sekilas |
| UC-09 | Melihat rating dan ulasan | Tamu, Pengguna, Admin | Melihat rata-rata, jumlah, dan daftar ulasan etape |
| UC-10 | Mendaftar | Tamu | Membuat akun |
| UC-11 | Masuk | Tamu, Admin | Autentikasi |
| UC-12 | Keluar | Pengguna, Admin | Mengakhiri sesi |
| UC-13 | Mengelola akun | Pengguna | Mengubah nama dan mengganti kata sandi |
| UC-14 | Memberi rating dan ulasan | Pengguna | Mengirim rating, komentar, dan foto opsional untuk satu etape |
| UC-15 | Mengubah ulasan sendiri | Pengguna | Mengubah rating, komentar, atau foto ulasan miliknya |
| UC-16 | Menyelesaikan misi dan memperoleh cap paspor | Tamu, Pengguna | Cap diberikan setelah misi etape selesai (3 keberhasilan); tersimpan di peramban |
| UC-17 | Moderasi ulasan | Admin | Menyembunyikan/menampilkan ulasan, menghapus foto |
| UC-18 | Kelola pengguna | Admin | Melihat pengguna, mengubah peran, menetapkan kata sandi sementara |

---

## 6. Spesifikasi Use Case (kasus utama)

### UC-02 Melihat detail etape
| | |
|---|---|
| Aktor | Tamu, Pengguna |
| Prakondisi | Etape yang dituju valid (salah satu dari lima etape) |
| Alur utama | 1. Aktor memilih etape. 2. Sistem menjalankan transisi (UC-08). 3. Sistem menampilkan artefak etape dan sapaan lokal. 4. Sistem menampilkan panel paspor dan rantang sekilas lalu menutupnya otomatis (tanpa memberi cap). 5. Aktor membaca kategori konten (kuliner, budaya, sejarah, tempat, cerita, kosakata) dalam bahasa terpilih. 6. Aktor dapat menuju bagian Rating & Ulasan |
| Alur alternatif | 5a. Teks Inggris kosong: sistem menampilkan teks Indonesia |
| Pascakondisi | Konten tampil dengan penanda sumber dan tingkat keyakinan |

### UC-09 Melihat rating dan ulasan
| | |
|---|---|
| Aktor | Tamu, Pengguna |
| Alur utama | 1. Aktor membuka bagian Rating & Ulasan pada halaman etape. 2. Sistem menampilkan rata-rata, jumlah ulasan, dan daftar ulasan terbaru (tidak termasuk yang disembunyikan) beserta foto. 3. Aktor memuat halaman ulasan berikutnya bila ada |
| Alur alternatif | 2a. Belum ada ulasan: sistem menampilkan keterangan "belum ada ulasan" |
| Pascakondisi | Ulasan tampil sebagai teks biasa |

### UC-10 Mendaftar
| | |
|---|---|
| Aktor | Tamu |
| Prakondisi | Aktor belum masuk |
| Alur utama | 1. Aktor membuka form daftar. 2. Aktor mengisi nama, email, kata sandi. 3. Sistem memvalidasi data. 4. Sistem menyimpan akun (kata sandi di-hash) dengan peran pengguna. 5. Sistem memasukkan aktor ke sesi dan mengembalikannya ke halaman sebelumnya |
| Alur alternatif | 3a. Email sudah terdaftar atau data tidak valid: sistem menampilkan pesan kesalahan dan form tetap terisi. 3b. Terlalu banyak percobaan: sistem membatasi sementara |
| Pascakondisi | Akun tercatat; aktor menjadi Pengguna Terdaftar |

### UC-11 Masuk
| | |
|---|---|
| Aktor | Tamu, Admin |
| Prakondisi | Aktor memiliki akun |
| Alur utama | 1. Aktor membuka form masuk. 2. Aktor mengisi email dan kata sandi. 3. Sistem memverifikasi. 4. Sistem membuat sesi baru. 5. Dialog tertutup dan aktor tetap di halaman yang sedang dibuka (mis. halaman etape tempat ia ingin memberi rating); Admin mendapat tautan "Moderasi" di header |
| Alur alternatif | 3a. Kredensial salah: sistem menampilkan pesan generik tanpa membocorkan bagian mana yang salah. 3b. Terlalu banyak percobaan: sistem membatasi sementara |
| Pascakondisi | Sesi aktif |

### UC-14 Memberi rating dan ulasan
| | |
|---|---|
| Aktor | Pengguna Terdaftar |
| Prakondisi | Aktor sudah masuk; etape valid |
| Alur utama | 1. Aktor membuka bagian Rating & Ulasan pada halaman etape. 2. Aktor memilih bintang 1–5. 3. Aktor dapat menulis komentar dan melampirkan 1–4 foto. 4. Aktor mengirim. 5. Sistem memvalidasi seluruh input. 6. Sistem menyimpan ulasan dan foto dalam satu transaksi. 7. Sistem memperbarui rata-rata dan daftar ulasan |
| Alur alternatif | 1a. Aktor belum masuk: sistem membuka dialog masuk/daftar (UC-11/UC-10) di halaman yang sama. 4a. Pengiriman ganda: sistem tidak membuat ulasan ganda. 5a. Validasi gagal (rating kosong atau di luar 1–5, komentar terlalu panjang, foto lebih dari 4, jenis atau ukuran foto tidak sesuai): sistem menampilkan pesan per kolom, dan isi form dipertahankan. 6a. Sesi habis: sistem meminta aktor masuk kembali, isi form dipertahankan. 6b. Penyimpanan gagal: transaksi dibatalkan, berkas foto yang sudah tertulis dihapus |
| Pascakondisi | Satu ulasan per pengguna per etape; cap tidak terpengaruh |

### UC-15 Mengubah ulasan sendiri
| | |
|---|---|
| Aktor | Pengguna Terdaftar |
| Prakondisi | Aktor sudah memiliki ulasan untuk etape tersebut |
| Alur utama | 1. Sistem menampilkan form berisi rating, komentar, dan foto sebelumnya. 2. Aktor mengubah rating, komentar, menambah foto, atau menandai foto untuk dihapus (total foto maksimal 4). 3. Sistem memvalidasi dan menyimpan. 4. Sistem memperbarui rata-rata dan daftar ulasan |
| Alur alternatif | 3a. Validasi gagal: sama dengan UC-14 5a |
| Pascakondisi | Rating tidak dapat dihapus oleh pengguna |

### UC-16 Menyelesaikan misi dan memperoleh cap paspor
| | |
|---|---|
| Aktor | Tamu, Pengguna Terdaftar |
| Prakondisi | Aktor berada di halaman etape yang punya misi |
| Alur utama | 1. Aktor membuka bagian Misi etape (Medan: pesan tepat waktu; Bukit Lawang: foto dari jarak aman; Tanah Karo: belanja ke pasar; Danau Toba: tebak persinggahan; Nias: lompat batu). 2. Aktor memainkan misi; sistem menghitung keberhasilan (●●○ → 3/3). 3. Pada keberhasilan ketiga, sistem menyimpan cap etape beserta waktunya di peramban. 4. Sistem memutar upacara stempel (cap mendarat, lalu terbang ke tombol Paspor) dan memperbarui progres paspor |
| Alur alternatif | 3a. Etape itu sudah dicap: tidak ada cap baru, tanggal lama dipertahankan, dialog menyatakan "cap sudah ada". 2a. Aktor menekan "Main lagi": hitungan diulang |
| Pascakondisi | Paling banyak satu cap per etape di peramban; tidak ada data cap di server |

### UC-17 Moderasi ulasan
| | |
|---|---|
| Aktor | Admin |
| Prakondisi | Admin sudah masuk |
| Alur utama | 1. Admin membuka daftar ulasan dan dapat memfilter per etape atau status tersembunyi. 2. Admin menyembunyikan atau menampilkan kembali sebuah ulasan, atau menghapus foto pada ulasan. 3. Sistem menyimpan perubahan |
| Alur alternatif | 2a. Penghapusan foto: sistem meminta konfirmasi dan menghapus berkasnya |
| Pascakondisi | Ulasan tersembunyi tidak tampil publik |

---

## 7. Pertanyaan dan hal terbuka
1. Format SRS yang diminta dosen **[ISI]**
2. Nama kelompok dan nama anggota **[ISI]**
3. Apakah fitur O (audio, ganti kata sandi pengguna oleh Admin / Kelola Pengguna) tetap ditargetkan
4. Apakah transisi kendaraan juga berlaku saat berpindah dari halaman Kredit atau Akun, atau hanya antar-etape
5. Konfirmasi asumsi A1–A6 (bagian 2.5)

---

## Lampiran A. Perubahan dari v0.1

| Bagian v0.1 | Perubahan di v0.2 |
|---|---|
| Fungsi utama 6 (panel admin CRUD konten dan media) | Dihapus; konten etape statis |
| FR-11, FR-14, UC-06, UC-14 (paspor/rantang tamu dan sinkronisasi) | Dihapus; tamu tidak mencap. Rantang tetap di peramban (FR-11 baru) |
| FR-12, UC-12 (mencap otomatis saat tiba) | Diganti FR-24 dan UC-16: cap lewat misi (v0.4; sebelumnya setelah rating) |
| FR-13 (rantang di akun) | Diubah: rantang di peramban |
| FR-20, FR-26, UC-07, UC-20 (masukan/koreksi) | Dihapus (asumsi A3) |
| FR-21–25, UC-15–19 (CRUD etape, konten, rute, media, verifikasi) | Dihapus |
| FR-27, UC-21 (kelola pengguna) | Dipertahankan, opsional (FR-28, UC-18) |
| FR-16–19 (akun, peran) | Dipertahankan, ditambah kelola akun (FR-18) |
| FR-09, UC-08 (kredit media) | Dipertahankan sebagai halaman statis (FR-09, UC-07) |
| Baru | FR-19–25 (rating, ulasan, foto, cap), FR-26–27 (moderasi), NFR-08–10 (foto, XSS, privasi) |
| Teknologi: React (Vite) + Sanctum SPA | Diganti Blade + sesi bawaan Laravel |

## Lampiran B. Perubahan dari v0.2 ke v0.3

| Bagian | Perubahan |
|---|---|
| 2.4 | Batasan sesi/cache berbasis berkas |
| 2.5 | Tambah asumsi A5 (tanpa hapus akun) dan A6 (foto aktif hanya bila GD ada) |
| FR-21 | Foto diproses ulang; dinonaktifkan bila GD tidak ada |
| FR-29 (baru) | Halaman galat 403/404/419/429 |
| NFR-07, 08, 10 | Pengalihan internal saja; foto disimpan ulang dan folder tanpa eksekusi skrip; EXIF selalu dihapus |
| Diagram use case | Aktor abstrak Pengunjung; Admin dapat melihat ulasan (UC-09); include UC-02 → UC-08; include UC-01 → UC-08 dan UC-08 → UC-04 dihapus |

## Lampiran C. Perubahan dari v0.3 ke v0.4 (sinkron dengan prototipe terbaru)

| Bagian | Perubahan | Alasan (prototipe) |
|---|---|---|
| 1.2, 1.3, 2.2, 2.3 | Cap berasal dari misi, bukan rating; paspor milik peramban | `SL.mission` / `SL.earn` di `shared.js`; kunci `sl-passport` |
| 2.5 A1, A5 | Alasan "cap permanen" dihapus | Cap tidak lagi terikat ulasan |
| 2.5 A7 (baru) | Cap di `localStorage`, tidak tersinkron, dapat dimanipulasi | Konsekuensi cap tanpa server |
| FR-13, FR-24 | Paspor untuk tamu dan pengguna; cap lewat misi, idempoten | `earn()` menyimpan hanya cap pertama |
| FR-25, UC-11, UC-14 | Masuk/daftar berupa dialog di halaman yang sama; admin tetap di halaman asal | `ui.js`: `<dialog class="authd">` |
| FR-30 (baru) | Navigasi bab lengket di halaman etape | `.chap` + `buildChap()` |
| UC-16 | Ditulis ulang: misi dan cap, aktor Tamu dan Pengguna, tidak lagi extend UC-14 | Lihat di atas |
| Diagram use case | UC-16 dihubungkan ke Pengunjung; panah `<<extend>>` ke UC-14 dihapus | |
| Basis data | Kolom `reviews.stamped_at` dihapus | Cap tidak disimpan di server |
