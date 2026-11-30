<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PeriksaLingkungan extends Command
{
    protected $signature = 'singgah:cek';

    protected $description = 'Periksa lingkungan: PHP, kunci aplikasi, basis data, tabel, folder tulis, ekstensi';

    public function handle(): int
    {
        $gagal = 0;
        $cek = function (string $nama, bool $ok, string $saran = '') use (&$gagal): void {
            $this->line(($ok ? '  [OK]    ' : '  [GAGAL] ').$nama);
            if (! $ok) {
                $gagal++;
                if ($saran !== '') {
                    $this->line('          -> '.$saran);
                }
            }
        };

        $this->info('Pemeriksaan lingkungan Singgah Lah');
        $cek('PHP '.PHP_VERSION.' (butuh 8.3 atau lebih baru)', version_compare(PHP_VERSION, '8.3.0', '>='), 'Pakai PHP 8.3+.');
        $cek('APP_KEY terisi', (string) config('app.key') !== '', 'Jalankan: php artisan key:generate');

        $default = config('database.default');
        $db = (string) config("database.connections.$default.database");
        $dbOk = true;
        $err = '';
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $dbOk = false;
            $err = mb_substr($e->getMessage(), 0, 200);
        }
        $cek("Koneksi basis data ($default / $db)", $dbOk, 'Nyalakan MySQL, buat database "'.$db.'", dan cek DB_* di .env. Galat: '.$err);

        if ($dbOk) {
            foreach (['users', 'reviews', 'review_photos'] as $tabel) {
                $cek("Tabel $tabel", Schema::hasTable($tabel), 'Jalankan: php artisan migrate');
            }
            if (Schema::hasTable('users')) {
                $cek('Kolom users.role', Schema::hasColumn('users', 'role'), 'Skema lama terdeteksi. Jalankan: php artisan migrate:fresh --seed');
            }
        }

        foreach (['framework/sessions', 'framework/views', 'framework/cache', 'logs'] as $d) {
            $p = storage_path($d);
            if (! is_dir($p)) {
                @mkdir($p, 0775, true);
            }
            $cek("storage/$d ada dan dapat ditulis", is_dir($p) && is_writable($p), 'Buat folder itu dan beri izin tulis.');
        }

        $up = public_path('uploads/reviews');
        if (! is_dir($up)) {
            @mkdir($up, 0775, true);
        }
        $cek('public/uploads/reviews dapat ditulis', is_dir($up) && is_writable($up), 'Buat folder itu dan beri izin tulis (untuk foto ulasan).');

        $cek('Ekstensi mbstring', extension_loaded('mbstring'), 'Aktifkan extension=mbstring di php.ini.');
        $cek('Ekstensi fileinfo (cek jenis foto)', extension_loaded('fileinfo'), 'Aktifkan extension=fileinfo di php.ini.');
        $cek('Ekstensi GD (unggah foto)', extension_loaded('gd'), 'Aktifkan extension=gd di php.ini. Tanpa GD, unggah foto dinonaktifkan otomatis.');
        $this->line('  APP_DEBUG='.(config('app.debug') ? 'true' : 'false').'  (isi true di .env lokal agar pesan galat server tampil)');

        $this->newLine();
        $this->line($gagal ? "$gagal masalah ditemukan. Perbaiki yang bertanda [GAGAL] lalu jalankan lagi." : 'Semua pemeriksaan lolos.');

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
