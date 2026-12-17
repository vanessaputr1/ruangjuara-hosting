<?php

use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PublicReportController;
use App\Http\Controllers\Visitor\BookmarkController;
use App\Http\Controllers\Visitor\VisitorAuthController;
use App\Http\Controllers\Visitor\VisitorProfileController;
use Illuminate\Support\Facades\Route;

// ====================================================
// 1. PUBLIC ROUTES (Akses Terbuka Tanpa Login)
// ====================================================
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kegiatan', [EventController::class, 'index'])->name('events.index');
Route::get('/kegiatan/{slug}', [EventController::class, 'show'])->name('events.show');
// Webhook Callback Resmi Midtrans (Tanpa CSRF & Auth)
Route::post('/midtrans/webhook', [\App\Http\Controllers\Public\MidtransWebhookController::class, 'handle'])->name('midtrans.webhook');

// ====================================================
// 2. AUTHENTICATION & PROTECTED ROUTES: VISITOR
// ====================================================
Route::middleware('guest:visitor')->group(function () {
    Route::get('/masuk', [VisitorAuthController::class, 'showLoginForm'])->name('visitor.login');
    Route::post('/masuk', [VisitorAuthController::class, 'login'])->middleware('throttle:6,1')->name('visitor.login.submit');
    Route::get('/daftar', [VisitorAuthController::class, 'showRegisterForm'])->name('visitor.register');
    Route::post('/daftar', [VisitorAuthController::class, 'register'])->middleware('throttle:6,1')->name('visitor.register.submit');
});

Route::middleware('auth:visitor')->group(function () {
    Route::post('/keluar', [VisitorAuthController::class, 'logout'])->name('visitor.logout');

    // Direct Redirect Pendaftaran & Unduh Guidebook
    Route::get('/kegiatan/{slug}/daftar', [EventController::class, 'redirectRegistration'])->name('events.register.redirect');
    Route::get('/kegiatan/{slug}/guidebook', [EventController::class, 'redirectGuidebook'])->name('events.guidebook.redirect');

    // Bookmark Kegiatan
    Route::get('/peserta/tersimpan', [BookmarkController::class, 'index'])->name('visitor.bookmarks.index');
    Route::post('/kegiatan/{event}/bookmark', [BookmarkController::class, 'toggle'])->name('visitor.bookmarks.toggle');

    // Laporan Kegiatan (Report)
    Route::get('/kegiatan/{slug}/laporkan', [PublicReportController::class, 'create'])->name('visitor.reports.create');
    Route::post('/kegiatan/{slug}/laporkan', [PublicReportController::class, 'store'])->middleware('throttle:5,1')->name('visitor.reports.store');

    // Profil Peserta & Riwayat Laporan
    Route::get('/peserta/profil', [VisitorProfileController::class, 'edit'])->name('visitor.profile.edit');
    Route::put('/peserta/profil', [VisitorProfileController::class, 'update'])->name('visitor.profile.update');
});

// ====================================================
// 3. AUTHENTICATION & PROTECTED ROUTES: ORGANIZER
// ====================================================
Route::prefix('penyelenggara')->name('organizer.')->group(function () {
    Route::middleware('guest:organizer')->group(function () {
        Route::get('/masuk', [\App\Http\Controllers\Organizer\OrganizerAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/masuk', [\App\Http\Controllers\Organizer\OrganizerAuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
        Route::get('/daftar', [\App\Http\Controllers\Organizer\OrganizerAuthController::class, 'showRegisterForm'])->name('register');
        Route::post('/daftar', [\App\Http\Controllers\Organizer\OrganizerAuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
    });

    Route::middleware('auth:organizer')->group(function () {
        Route::post('/keluar', [\App\Http\Controllers\Organizer\OrganizerAuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [\App\Http\Controllers\Organizer\OrganizerDashboardController::class, 'index'])->name('dashboard');

        // Profil Organisasi
        Route::get('/profil', [\App\Http\Controllers\Organizer\OrganizerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [\App\Http\Controllers\Organizer\OrganizerProfileController::class, 'update'])->name('profile.update');

        // CRUD Kegiatan Penyelenggara
        Route::resource('kegiatan', \App\Http\Controllers\Organizer\OrganizerEventController::class)
            ->parameters(['kegiatan' => 'event'])
            ->names('events');

        // Pembayaran Biaya Publikasi Midtrans
        Route::get('/pembayaran/{event}', [\App\Http\Controllers\Organizer\OrganizerTransactionController::class, 'pay'])->name('transactions.pay');
        Route::get('/pembayaran/{event}/cek-status', [\App\Http\Controllers\Organizer\OrganizerTransactionController::class, 'checkStatus'])->name('transactions.check');
        Route::get('/pembayaran/{event}/cek-status-json', [\App\Http\Controllers\Organizer\OrganizerTransactionController::class, 'checkStatusJson'])->name('transactions.check-json');
        Route::post('/pembayaran/{event}/simulasi-lunas', [\App\Http\Controllers\Organizer\OrganizerTransactionController::class, 'simulateSettlement'])->name('transactions.simulate');
    });
});

// ====================================================
// 4. AUTHENTICATION & PROTECTED ROUTES: ADMIN
// ====================================================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/masuk', [\App\Http\Controllers\Admin\AdminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/masuk', [\App\Http\Controllers\Admin\AdminAuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/keluar', [\App\Http\Controllers\Admin\AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index'])->name('dashboard');

        // Verifikasi & Moderasi Kegiatan
        Route::get('/kegiatan', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'index'])->name('events.index');
        Route::get('/kegiatan/{event}', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'show'])->name('events.show');
        Route::post('/kegiatan/{event}/approve-initial', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'approveInitial'])->name('events.approve-initial');
        Route::post('/kegiatan/{event}/request-revision', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'requestRevision'])->name('events.request-revision');
        Route::post('/kegiatan/{event}/reject', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'reject'])->name('events.reject');
        Route::post('/kegiatan/{event}/approve-final', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'approveFinal'])->name('events.approve-final');
        Route::post('/kegiatan/{event}/unpublish', [\App\Http\Controllers\Admin\AdminEventVerificationController::class, 'unpublish'])->name('events.unpublish');

        // Manajemen Data Master
        Route::get('/master-data', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'index'])->name('masters.index');
        Route::post('/master-data/{type}', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'store'])->name('masters.store');
        Route::delete('/master-data/{type}/{id}', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'destroy'])->name('masters.destroy');

        // Manajemen Penyelenggara
        Route::get('/penyelenggara', [\App\Http\Controllers\Admin\AdminOrganizerController::class, 'index'])->name('organizers.index');
        Route::get('/penyelenggara/{organizer}', [\App\Http\Controllers\Admin\AdminOrganizerController::class, 'show'])->name('organizers.show');

        // Tindak Lanjut Laporan Pengguna
        Route::get('/laporan', [\App\Http\Controllers\Admin\AdminReportController::class, 'index'])->name('reports.index');
        Route::put('/laporan/{report}', [\App\Http\Controllers\Admin\AdminReportController::class, 'update'])->name('reports.update');

        // Statistik & Analitik Platform
        Route::get('/analitik', [\App\Http\Controllers\Admin\AdminAnalyticsController::class, 'index'])->name('analytics.index');
    });
});