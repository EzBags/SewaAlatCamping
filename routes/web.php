<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BookingCheckController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Dashboard;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik (pengunjung)
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/katalog', CatalogController::class)->name('catalog');
Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');

Route::get('/reservasi', [ReservationController::class, 'create'])->name('reservation.create');
Route::post('/reservasi', [ReservationController::class, 'store'])->middleware('throttle:10,1')->name('reservation.store');
Route::get('/reservasi/ketersediaan', [ReservationController::class, 'availability'])->middleware('throttle:60,1')->name('reservation.availability');

Route::get('/bayar/{booking:code}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/bayar/{booking:code}', [PaymentController::class, 'pay'])->middleware('throttle:10,1')->name('payment.pay');

Route::get('/cek-booking', [BookingCheckController::class, 'form'])->name('booking-check.form');
Route::post('/cek-booking', [BookingCheckController::class, 'verify'])->middleware('throttle:10,1')->name('booking-check.verify');
Route::get('/cek-booking/{code}', [BookingCheckController::class, 'show'])->name('booking-check.show');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Akun pengguna (semua peran yang login)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:user,staff,admin'])->prefix('akun')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::get('/profil', [AccountController::class, 'editProfile'])->name('profile');
    Route::put('/profil', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [AccountController::class, 'updatePassword'])->name('password.update');
    Route::get('/booking/{booking:code}', [AccountController::class, 'showBooking'])->name('booking');
    Route::post('/booking/{booking:code}/batal', [AccountController::class, 'requestCancellation'])->name('booking.cancel');
    Route::post('/booking/{booking:code}/bayar-penggantian', [AccountController::class, 'payReplacement'])->name('booking.replacement');
});

/*
|--------------------------------------------------------------------------
| Dashboard staff & admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:staff,admin'])->prefix('dashboard')->name('dashboard')->group(function () {
    Route::get('/', Dashboard\DashboardController::class);

    Route::name('.')->group(function () {
        Route::get('/booking', [Dashboard\BookingController::class, 'index'])->name('bookings.index');
        Route::get('/cari-kode', [Dashboard\BookingController::class, 'find'])->name('bookings.find');
        Route::get('/booking/{booking:code}', [Dashboard\BookingController::class, 'show'])->name('bookings.show');
        Route::post('/booking/{booking:code}/ambil', [Dashboard\BookingController::class, 'pickup'])->name('bookings.pickup');
        Route::post('/booking/{booking:code}/tidak-diambil', [Dashboard\BookingController::class, 'noShow'])->name('bookings.no-show');
        Route::post('/booking/{booking:code}/kembali', [Dashboard\BookingController::class, 'return'])->name('bookings.return');
        Route::post('/booking/{booking:code}/penggantian-lunas', [Dashboard\BookingController::class, 'replacementPaid'])->name('bookings.replacement');

        Route::get('/pembatalan', [Dashboard\CancellationController::class, 'index'])->name('cancellations.index');
        Route::post('/pembatalan/{cancellation}', [Dashboard\CancellationController::class, 'decide'])->name('cancellations.decide');

        Route::get('/kondisi-alat', Dashboard\DamageReportController::class)->name('damages.index');
        Route::get('/laporan', Dashboard\ReportController::class)->name('reports.index');

        Route::resource('alat', Dashboard\ItemController::class)->except('show')->parameters(['alat' => 'item'])->names('items');
        Route::resource('kategori', Dashboard\CategoryController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['kategori' => 'category'])->names('categories');
        Route::resource('paket', Dashboard\PackageController::class)->except('show')->parameters(['paket' => 'package'])->names('packages');
        Route::resource('artikel', Dashboard\ArticleController::class)->except('show')->parameters(['artikel' => 'article'])->names('articles');
    });
});

/*
|--------------------------------------------------------------------------
| Khusus admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('dashboard/admin')->name('admin.')->group(function () {
    Route::resource('pengguna', UserController::class)->except('show')->parameters(['pengguna' => 'user'])->names('users');
    Route::get('/catatan-tindakan', ActivityLogController::class)->name('logs.index');
});
