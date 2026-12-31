<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComplaintTicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficerComplaintController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentComplaintController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman utama: jika belum login ke /login, jika sudah login ke /home
Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Autentikasi & Registrasi Pengguna
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->middleware('guest')->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['guest', 'throttle:register-student'])
    ->name('register.process');

// Feed Transparansi Publik (dapat diakses seluruh sivitas akademika)
Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
Route::get('/feed/{kode}', [FeedController::class, 'show'])->name('feed.show');

// Halaman Terproteksi (Wajib Login & Akun Aktif)
Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/home', [DashboardController::class, 'index'])->name('dashboard');

    // Notifikasi & Profil milik pengguna yang sedang login (semua role)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifikasi.read-all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'markAsRead'])
        ->whereNumber('notification')
        ->name('notifikasi.read');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password.update');

    // Portal Pengaduan Mahasiswa (role: user)
    Route::prefix('pengaduan/student')->middleware('role:user')->group(function () {
        Route::get('/', [StudentComplaintController::class, 'index'])->name('pengaduan.index');
        Route::get('/create', [StudentComplaintController::class, 'create'])->name('pengaduan.create');
        Route::post('/predict', [StudentComplaintController::class, 'predict'])->name('pengaduan.predict');
        Route::post('/', [StudentComplaintController::class, 'store'])
            ->middleware('throttle:create-ticket')
            ->name('pengaduan.store');
        Route::get('/{kode}', [StudentComplaintController::class, 'show'])->name('pengaduan.show');
        Route::post('/{kode}/komentar', [StudentComplaintController::class, 'comment'])->name('pengaduan.comment');
        Route::post('/{kode}/rating', [StudentComplaintController::class, 'rate'])->name('pengaduan.rate');
    });

    // Portal Penanganan Pengaduan Petugas & Super Admin (role: petugas, superadmin)
    Route::prefix('pengaduan/officer')->middleware('role:petugas,superadmin')->group(function () {
        Route::get('/', [OfficerComplaintController::class, 'index'])->name('petugas.pengaduan.index');
        Route::get('/{kode}', [OfficerComplaintController::class, 'show'])->name('petugas.pengaduan.show');
        Route::put('/{kode}', [OfficerComplaintController::class, 'update'])->name('petugas.pengaduan.update');
        Route::post('/{kode}/alihkan', [OfficerComplaintController::class, 'transfer'])->name('petugas.pengaduan.transfer');
        Route::patch('/{kode}/ai-review', [OfficerComplaintController::class, 'reviewAi'])->name('petugas.pengaduan.ai-review');
    });

    // Kerangka Rute Tiket Pengaduan (API / Internal JSON)
    Route::prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', [ComplaintTicketController::class, 'index'])->name('index');
        Route::get('/create', [ComplaintTicketController::class, 'create'])->middleware('role:user')->name('create');
        Route::post('/', [ComplaintTicketController::class, 'store'])
            ->middleware(['role:user', 'throttle:create-ticket'])
            ->name('store');
        Route::get('/{id}', [ComplaintTicketController::class, 'show'])->name('show');
        Route::patch('/{id}/status', [ComplaintTicketController::class, 'updateStatus'])
            ->middleware('role:petugas,superadmin')
            ->name('update-status');
    });

    // Kerangka Rute Master Lokasi Kampus
    Route::prefix('locations')->name('locations.')->group(function () {
        Route::get('/', [LocationController::class, 'index'])->name('index');
        Route::post('/', [LocationController::class, 'store'])->middleware('role:superadmin')->name('store');
        Route::get('/{id}', [LocationController::class, 'show'])->name('show');
        Route::delete('/{id}', [LocationController::class, 'destroy'])->middleware('role:superadmin')->name('destroy');
    });

    // Portal Super Admin (role: superadmin)
    Route::prefix('admin')->name('admin.')->middleware('role:superadmin')->group(function () {
        Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');

        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}/status', [AdminController::class, 'toggleUserStatus'])
            ->whereNumber('user')
            ->name('users.toggle-status');

        Route::get('/categories', [AdminController::class, 'categories'])->name('categories.index');
        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [AdminController::class, 'updateCategory'])
            ->whereNumber('category')
            ->name('categories.update');
        Route::patch('/categories/{category}/status', [AdminController::class, 'toggleCategoryStatus'])
            ->whereNumber('category')
            ->name('categories.toggle-status');

        Route::get('/services', [AdminController::class, 'services'])->name('services.index');
        Route::post('/services', [AdminController::class, 'storeService'])->name('services.store');
        Route::put('/services/{service}', [AdminController::class, 'updateService'])
            ->whereNumber('service')
            ->name('services.update');
        Route::patch('/services/{service}/status', [AdminController::class, 'toggleServiceStatus'])
            ->whereNumber('service')
            ->name('services.toggle-status');

        Route::get('/locations', [AdminController::class, 'locations'])->name('locations.index');
        Route::post('/locations', [AdminController::class, 'storeLocation'])->name('locations.store');
        Route::put('/locations/{location}', [AdminController::class, 'updateLocation'])
            ->whereNumber('location')
            ->name('locations.update');
        Route::patch('/locations/{location}/status', [AdminController::class, 'toggleLocationStatus'])
            ->whereNumber('location')
            ->name('locations.toggle-status');

        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])
            ->whereNumber('announcement')
            ->name('announcements.update');
        Route::patch('/announcements/{announcement}/status', [AnnouncementController::class, 'toggleStatus'])
            ->whereNumber('announcement')
            ->name('announcements.toggle-status');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
            ->whereNumber('announcement')
            ->name('announcements.destroy');
    });
});
