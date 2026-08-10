<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\HasilUjianController as AdminHasilController;
use App\Http\Controllers\Admin\KategoriSoalController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\PesertaController as AdminPesertaController;
use App\Http\Controllers\Admin\SoalController;
use App\Http\Controllers\Admin\UjianController as AdminUjianController;
use App\Http\Controllers\Peserta\AuthController as PesertaAuthController;
use App\Http\Controllers\Peserta\DashboardController as PesertaDashboardController;
use App\Http\Controllers\Peserta\ExamController as PesertaExamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Root Route
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return redirect()->route('peserta.login');
});

/*
|--------------------------------------------------------------------------
| 1. AREA PESERTA
|--------------------------------------------------------------------------
*/
Route::prefix('peserta')->name('peserta.')->group(function () {

    // 1.1 Auth Routes Peserta (Hanya untuk yang BELUM Login)
    Route::middleware(['guest:peserta'])->group(function () {
        Route::get('/login', [PesertaAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [PesertaAuthController::class, 'login'])->name('login.post');
    });

    // 1.2 Authenticated Peserta Routes (Hanya untuk yang SUDAH Login)
    Route::middleware(['auth:peserta'])->group(function () {

        // Logout Peserta
        Route::post('/logout', [PesertaAuthController::class, 'logout'])->name('logout');

        // Dashboard Utama Peserta
        Route::get('/dashboard', [PesertaDashboardController::class, 'index'])->name('dashboard');

        // Flow Pengerjaan Ujian
        Route::prefix('ujian')->name('ujian.')->group(function () {
            // Instruksi & Konfirmasi Ujian
            Route::get('/{ujian}/welcome', [PesertaExamController::class, 'welcome'])->name('welcome');

            // Start / Resume Attempt
            Route::post('/{ujian}/start', [PesertaExamController::class, 'start'])->name('start');

            // Lembar Pengerjaan Soal
            Route::get('/{ujian}', [PesertaExamController::class, 'show'])->name('show');

            // Engine Auto-Save Async & Anti-Curang Logger
            Route::post('/{ujian}/save-answer', [PesertaExamController::class, 'saveAnswer'])->name('save-answer');
            Route::post('/{ujian}/log-event', [PesertaExamController::class, 'logEvent'])->name('log-event');

            // Submit & Halaman Selesai
            Route::post('/{ujian}/submit', [PesertaExamController::class, 'submit'])->name('submit');
            Route::get('/{ujian}/selesai', [PesertaExamController::class, 'selesai'])->name('selesai');
        });
    });
});

/*
|--------------------------------------------------------------------------
| 2. AREA ADMIN
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth:web'])->group(function () {

    // Dashboard Utama Admin
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Route Quick Action: Toggle Gerbang Akses Ujian (Global Switch)
    Route::post('/dashboard/toggle-ujian', [AdminDashboardController::class, 'toggleUjianAkses'])->name('dashboard.toggle-ujian');

    // Master Data Peserta
    Route::post('/peserta/import', [AdminPesertaController::class, 'import'])->name('peserta.import');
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
        Route::get('/{ujian}', [AdminHasilController::class, 'show'])->name('show');
        Route::get('/{ujian}/export-excel', [AdminHasilController::class, 'exportExcel'])->name('export.excel');
        Route::get('/{ujian}/export-pdf', [AdminHasilController::class, 'exportPdf'])->name('export.pdf');
    });
});

/*
|--------------------------------------------------------------------------
| 3. BREEZE AUTH ROUTES (Admin Standard Login)
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';
