
## Perbaikan: direktif Blade menempel pada teks (temuan P8)
- Penyebab: `@section('title')Teks@endsection` dengan teks berakhir huruf/angka. Blade hanya mengenali direktif bila tidak didahului karakter kata (`\B@`), sehingga `@endsection` tercetak mentah di `<title>`, seksi menggantung, dan buffer output bocor (tes berstatus risky).
- Berkas terdampak (12): `admin`, `akun`, `kredit`, `errors/{403,404,419,429}`, dan lima view `etape/*`.
- Perbaikan: `title` dan `description` memakai bentuk inline `@section('title', '...')` (tanpa penutup, otomatis di-escape); `body_attrs` diberi spasi di sekitar isi sebelum `@endsection`, tanpa pembungkus `{!! !!}`.
- Temuan tambahan: kelima view etape memakai judul dan deskripsi beranda ("Singgah Lah · Sumatera Utara"). Dipulihkan ke judul dan deskripsi asli per etape dari prototipe.
- Penjaga: `tests/Feature/BladeSectionsTest.php` (judul tiap halaman, judul etape unik, halaman galat, atribut body, dan pemindaian sumber untuk pola yang menempel).
- Belum dijalankan di PHP (sandbox ini tidak punya PHP): perbaikan diverifikasi dengan simulasi aturan pengenal direktif Blade (semua `@section` blok seimbang dengan penutupnya), bukan dengan `php artisan test`.

## Pembaruan Medan digabung (medan-update)
- Sumber: `medan-update.zip` (dibuat dari basis sebelum perbaikan Blade, sehingga sempat terpisah dari versi Laravel ini).
- Digabung: `resources/views/etape/medan.blade.php` (Pancake Durian menggantikan Durian Medan, Sate Memeng di Malam, foto asli untuk Istana Maimun, Tjong A Fie Mansion, dan Masjid Raya Al-Mashun, gaya misi Medan yang diringkas), `resources/views/kredit.blade.php` (27 kredit foto), `docs/daftar-foto.md`, dan 27 foto `public/img/medan-*.jpg`.
- Diterapkan ulang setelah penggabungan, karena basis lama masih memuatnya: bentuk inline `@section('title', ...)` dan `description` untuk medan dan kredit, judul asli "Singgah Lah · Medan", dan `body_attrs` Medan (`data-etape="medan" data-t="sarapan"`) yang kosong pada basis lama.
- Tidak diubah: isi pembaruan selain kepala view.

## Pendaftaran gagal di lokal
- `storage/framework/{sessions,views}` dan `storage/logs`: ditambah `.gitignore` penanda. Zip membuang folder kosong, padahal `SESSION_DRIVER=file` butuh `framework/sessions`.
- `bootstrap/app.php`: galat 500 permintaan JSON menyertakan `{debug: pesan}` hanya bila `APP_DEBUG=true`; produksi tetap `{}`.
- `app/Console/Commands/PeriksaLingkungan.php`: `php artisan singgah:cek` memeriksa PHP, APP_KEY, koneksi basis data, tabel dan kolom `users.role`, folder tulis, serta ekstensi mbstring/fileinfo/GD (juga berguna untuk hosting).
