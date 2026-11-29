<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EtapeController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Singgah Lah (Kontrak K2)
|--------------------------------------------------------------------------
| Nama rute dipakai frontend lewat route('nama'). Jangan diganti sepihak.
| Pembatas 6 percobaan/menit dipasang pada masuk, daftar, dan kirim ulasan.
*/

// Halaman (view dimiliki Frontend)
Route::view('/', 'index')->name('home');
Route::get('/etape/{slug}', [EtapeController::class, 'show'])->name('etape');
Route::view('/kredit', 'kredit')->name('kredit');
Route::view('/akun', 'akun')->name('akun');
// /admin: tamu boleh membuka cangkangnya (ui.js menampilkan dialog masuk); pengguna biasa = 403.
Route::get('/admin', fn () => auth()->user()?->isAdmin() === false ? abort(403) : view('admin'))->name('admin');

// Halaman galat: kode hanya 403, 404, 419, 429. Selain itu otomatis 404.
Route::get('/galat/{kode}', fn (string $kode) => abort((int) $kode))
    ->where('kode', '403|404|419|429')
    ->name('galat');

// Tidak ada halaman masuk/daftar terpisah (hanya dialog); GET dialihkan ke beranda
Route::get('/login', fn () => redirect()->route('home'));
Route::get('/register', fn () => redirect()->route('home'));

// Autentikasi dan akun
Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['guest', 'throttle:6,1'])->name('register');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:6,1'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');
Route::put('/akun', [AccountController::class, 'update'])
    ->middleware('auth')->name('account.update');
Route::put('/akun/password', [AccountController::class, 'password'])
    ->middleware('auth')->name('account.password');

// Ulasan
Route::get('/etape/{slug}/reviews', [EtapeController::class, 'reviews'])
    ->name('reviews.index');
Route::post('/etape/{slug}/review', [ReviewController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])->name('reviews.store');

// Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('admin.reviews');
    Route::patch('/reviews/{id}', [AdminReviewController::class, 'toggle'])->name('admin.reviews.toggle');
    Route::delete('/review-photos/{id}', [AdminReviewController::class, 'destroyPhoto'])->name('admin.photos.destroy');
});
