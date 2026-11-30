<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/** Pesan galat dwibahasa [id, en], disalin dari server tiruan lama (app.js, sudah dihapus). */
class Bi
{
    public const NAME = ['Nama 2 sampai 50 karakter.', 'Name must be 2 to 50 characters.'];

    public const EMAIL_INVALID = ['Format email tidak valid.', 'Invalid email format.'];

    public const EMAIL_TAKEN = ['Email sudah terdaftar.', 'Email is already registered.'];

    public const PW_MIN = ['Kata sandi minimal 8 karakter.', 'Password must be at least 8 characters.'];

    public const PW_MAX = ['Kata sandi maksimal 72 karakter.', 'Password must be at most 72 characters.'];

    public const PW_OLD = ['Kata sandi lama salah.', 'Current password is incorrect.'];

    public const PW_NEW_MIN = ['Kata sandi baru minimal 8 karakter.', 'New password must be at least 8 characters.'];

    public const RATING = ['Pilih rating 1 sampai 5.', 'Choose a rating from 1 to 5.'];

    public const COMMENT = ['Komentar maksimal 1000 karakter.', 'Comment is limited to 1000 characters.'];

    public const PHOTOS_MAX = ['Maksimal 4 foto per ulasan.', 'A review can have up to 4 photos.'];

    public const PHOTO_BAD = ['Foto harus JPG, PNG, atau WebP (maks. 2 MB).', 'Photos must be JPG, PNG or WebP (max 2 MB).'];

    public const PHOTO_OFF = ['Unggah foto belum tersedia di server ini.', 'Photo upload is not available on this server.'];

    /** 422 {message, errors:{kolom:[id,en]}}. message 'generic' dipakai untuk gagal masuk. */
    public static function invalid(array $errors, string $message = ''): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => (object) $errors], 422);
    }

    public static function user($u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role];
    }
}
