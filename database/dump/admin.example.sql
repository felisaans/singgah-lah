-- Contoh INSERT admin pertama untuk phpMyAdmin (hosting tanpa SSH).
-- 1) Buat hash lokal:  php artisan tinker  ->  Hash::make('KATA-SANDI-KUAT')
-- 2) Ganti <HASH_BCRYPT> di bawah dengan hasilnya, lalu jalankan di phpMyAdmin.
-- JANGAN komit berkas yang sudah berisi hash asli ke repositori publik.
INSERT INTO `users` (`name`, `email`, `password`, `role`, `created_at`, `updated_at`)
VALUES ('Admin', 'admin@contoh.id', '<HASH_BCRYPT>', 'admin', NOW(), NOW());
