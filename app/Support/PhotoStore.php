<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Foto ulasan: diproses ulang dengan GD (sisi terpanjang <= 1000 px, EXIF hilang, nama acak). */
class PhotoStore
{
    public const DIR = 'uploads/reviews';

    public const MAX_BYTES = 2097152;

    public const MAX_PIXELS = 25000000;

    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /** true bila berkas benar-benar JPG/PNG/WebP (diverifikasi dari isinya) dan ukurannya wajar. */
    public static function valid(mixed $f): bool
    {
        if (! $f instanceof UploadedFile || ! $f->isValid() || $f->getSize() > self::MAX_BYTES) {
            return false;
        }
        $info = @getimagesize($f->getRealPath());

        return $info !== false
            && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            && $info[0] * $info[1] <= self::MAX_PIXELS;
    }

    /** Simpan, kembalikan path URL (mis. /uploads/reviews/abc.jpg) atau null bila gagal. */
    public static function store(UploadedFile $f): ?string
    {
        $src = @imagecreatefromstring((string) file_get_contents($f->getRealPath()));
        if (! $src) {
            return null;
        }
        if (function_exists('exif_read_data') && @exif_imagetype($f->getRealPath()) === IMAGETYPE_JPEG) {
            $ex = @exif_read_data($f->getRealPath());
            $rot = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 0] ?? 0;
            if ($rot && ($r = imagerotate($src, $rot, 0))) {
                $src = $r;
            }
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $k = min(1, 1000 / max($w, $h));
        $nw = max(1, (int) round($w * $k));
        $nh = max(1, (int) round($h * $k));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $dir = public_path(self::DIR);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $name = Str::random(32).'.jpg';
        $ok = imagejpeg($dst, $dir.'/'.$name, 82);

        return $ok ? '/'.self::DIR.'/'.$name : null;
    }

    public static function delete(string $path): void
    {
        $file = public_path(ltrim($path, '/'));
        if (str_starts_with(ltrim($path, '/'), self::DIR.'/') && is_file($file)) {
            @unlink($file);
        }
    }
}
