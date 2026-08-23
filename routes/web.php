<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DatabaseBackupController;
use App\Http\Controllers\Admin\HasilUjianController as AdminHasilController;
use App\Http\Controllers\Admin\KategoriSoalController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\PesertaController;
use App\Http\Controllers\Admin\PesertaController as AdminPesertaController;
use App\Http\Controllers\Admin\SoalController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UjianController as AdminUjianController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Peserta\DashboardController as PesertaDashboardController;
use App\Http\Controllers\Peserta\ExamController as PesertaExamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. ROOT & LOGIN UNIVERSAL (ADMIN & PESERTA)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Login Universal (Dapat diakses oleh siapa saja yang belum login)
Route::middleware(['guest:web', 'guest:peserta'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Logout Universal (Mencakup Guard Admin & Peserta)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| 2. AREA PESERTA (PROTECTED: auth:peserta)
|--------------------------------------------------------------------------
*/
Route::prefix('peserta')->name('peserta.')->middleware(['auth:peserta'])->group(function () {

    // Dashboard Utama Peserta
    Route::get('/dashboard', [PesertaDashboardController::class, 'index'])->name('dashboard');

    // Flow Pengerjaan Ujian
    Route::prefix('ujian')->name('ujian.')->group(function () {

        // Halaman Selesai Ujian & Ringkasan Nilai (Selalu bisa dibuka)
        Route::get('/{ujian}/selesai', [PesertaExamController::class, 'selesai'])->name('selesai');

        // ROUTE PROTEKSI GERBANG AKSES UJIAN GLOBAL
        Route::middleware(['exam.access'])->group(function () {
            // Instruksi & Konfirmasi Ujian
            Route::get('/{ujian}/welcome', [PesertaExamController::class, 'welcome'])->name('welcome');

            // Start / Resume Attempt
            Route::post('/{ujian}/start', [PesertaExamController::class, 'start'])->name('start');

            // Lembar Pengerjaan Soal (CAT Interface)
            Route::get('/{ujian}', [PesertaExamController::class, 'show'])->name('show');

            // Engine Auto-Save Async, Tandai Ragu-Ragu, & Anti-Curang Logger
            Route::post('/{ujian}/save-answer', [PesertaExamController::class, 'saveAnswer'])->name('save-answer');
            Route::post('/{ujian}/toggle-bookmark', [PesertaExamController::class, 'toggleBookmark'])->name('toggle-bookmark');
            Route::post('/{ujian}/log-event', [PesertaExamController::class, 'logEvent'])->name('log-event');

            // Submit Final Ujian
            Route::post('/{ujian}/submit', [PesertaExamController::class, 'submit'])->name('submit');
        });
    });
});

/*
|--------------------------------------------------------------------------
| 3. AREA ADMIN (PROTECTED: auth:web)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth:web'])->group(function () {

    // Dashboard Utama Admin
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Route Quick Action: Toggle Gerbang Akses Ujian (Global Switch)
    Route::post('/dashboard/toggle-ujian', [AdminDashboardController::class, 'toggleUjianAkses'])->name('dashboard.toggle-ujian');

    // Master Data Peserta
    Route::post('/peserta/import', [AdminPesertaController::class, 'import'])->name('peserta.import');
    Route::post('/peserta/bulk-delete', [PesertaController::class, 'bulkDelete'])->name('peserta.bulk-delete');
    Route::post('/peserta/{peserta}/reset-password', [AdminPesertaController::class, 'resetPassword'])->name('peserta.reset-password');
    Route::resource('/peserta', AdminPesertaController::class);

    // Kategori Soal
    Route::get('/kategori', [KategoriSoalController::class, 'index'])->name('kategori.index');
    Route::post('/kategori', [KategoriSoalController::class, 'store'])->name('kategori.store');
    Route::put('/kategori/{kategori}', [KategoriSoalController::class, 'update'])->name('kategori.update');
    Route::delete('/kategori/{kategori}', [KategoriSoalController::class, 'destroy'])->name('kategori.destroy');

    // Bank Soal
    Route::post('/soal/import', [SoalController::class, 'import'])->name('soal.import');
    Route::post('/soal/generate-ai', [SoalController::class, 'generateAi'])->name('soal.generate-ai');
    Route::resource('/soal', SoalController::class);

    // Manajemen Ujian
    Route::patch('/ujian/{ujian}/toggle-publish', [AdminUjianController::class, 'togglePublish'])->name('ujian.toggle-publish');
    // Toggle Rilis/Tampilkan Nilai ke Peserta
    Route::patch('/ujian/{ujian}/toggle-tampilkan-nilai', [AdminUjianController::class, 'toggleTampilkanNilai'])->name('ujian.toggle-tampilkan-nilai');
    Route::resource('/ujian', AdminUjianController::class);

    // Monitoring Real-time Ujian
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/', [MonitoringController::class, 'index'])->name('index');
        Route::get('/data', [MonitoringController::class, 'fetchData'])->name('data');
        Route::post('/attempt/{attempt}/reset', [MonitoringController::class, 'resetAttempt'])->name('reset-attempt');
        Route::post('/attempt/{attempt}/extend-time', [MonitoringController::class, 'extendTime'])->name('extend-time');
    });

    // Hasil, Ranking, & Export
    Route::prefix('hasil')->name('hasil.')->group(function () {
        Route::get('/', [AdminHasilController::class, 'index'])->name('index');

        // ROUTE AKSI MASSAL KELULUSAN
        Route::post('/bulk-update-status', [AdminHasilController::class, 'bulkUpdateStatus'])->name('bulk-update-status');
        Route::post('/auto-pass-quota', [AdminHasilController::class, 'autoPassByQuota'])->name('auto-pass-quota');

        // ROUTE TOGGLE RILIS NILAI VIA HASIL CONTROLLER
        Route::patch('/ujian/{id}/toggle-tampilkan-nilai', [AdminHasilController::class, 'toggleTampilkanNilai'])->name('toggle-tampilkan-nilai');

        // Export CSV/Excel & PDF (Server-side DomPDF)
        Route::get('/export-excel', [AdminHasilController::class, 'exportExcel'])->name('export-excel');
        Route::get('/export-pdf', [AdminHasilController::class, 'exportPdf'])->name('export-pdf');

        // Detail Hasil Ujian Peserta (Diposisikan paling bawah agar URL statis di atas tidak tertutup parameter wildcard {hasil})
        Route::get('/{hasil}', [AdminHasilController::class, 'show'])->name('show');
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SystemSettingController::class, 'index'])->name('general');
        Route::put('/', [SystemSettingController::class, 'update'])->name('update');
        Route::post('/reset', [SystemSettingController::class, 'reset'])->name('reset');
    });

    // Manajemen User Admin (System Maintenance)
    Route::resource('/users', AdminUserController::class)->except(['create', 'show', 'edit']);

    // Backup & Restore Database
    Route::prefix('backup')->name('backup.')->group(function () {
        Route::get('/', [DatabaseBackupController::class, 'index'])->name('index');
        Route::get('/download', [DatabaseBackupController::class, 'download'])->name('download');
        Route::post('/restore', [DatabaseBackupController::class, 'restore'])->name('restore');
    });

    // Audit Log & Activity Tracking
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
