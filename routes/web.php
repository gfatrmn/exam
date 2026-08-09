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

    // Auth Routes Peserta
    Route::get('/login', [PesertaAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [PesertaAuthController::class, 'login'])->name('login.store');
    Route::post('/logout', [PesertaAuthController::class, 'logout'])->name('logout');

    // Force Change Password Flow
    Route::get('/change-password', [PesertaAuthController::class, 'showChangePasswordForm'])->name('change-password');
    Route::post('/change-password', [PesertaAuthController::class, 'updatePassword'])->name('change-password.update');

    // Dashboard Peserta
    Route::get('/dashboard', [PesertaDashboardController::class, 'index'])->name('dashboard');
    Route::get('/ujian/{ujian}', [PesertaDashboardController::class, 'showInstructions'])->name('ujian.instructions');

    // Exam Engine Routes
    Route::prefix('exam')->name('exam.')->group(function () {
        Route::get('/{attempt}', [PesertaExamController::class, 'show'])->name('show');
        Route::post('/{attempt}/start', [PesertaExamController::class, 'startAttempt'])->name('start');
        Route::post('/{attempt}/auto-save', [PesertaExamController::class, 'autoSave'])->name('auto-save');
        Route::post('/{attempt}/event', [PesertaExamController::class, 'logEvent'])->name('event');
        Route::post('/{attempt}/submit', [PesertaExamController::class, 'submit'])->name('submit');
        Route::get('/{attempt}/result', [PesertaExamController::class, 'result'])->name('result');
    });
});

/*
|--------------------------------------------------------------------------
| 2. AREA ADMIN
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {

    // Dashboard Utama Admin
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Master Data Peserta
    Route::post('/peserta/import', [AdminPesertaController::class, 'import'])->name('peserta.import');
    Route::post('/peserta/{peserta}/reset-password', [AdminPesertaController::class, 'resetPassword'])->name('peserta.reset-password');
    Route::resource('/peserta', AdminPesertaController::class);

    // Kategori Soal (Deklarasi Manual untuk Menjamin Penamaan Route)
    Route::get('/kategori', [KategoriSoalController::class, 'index'])->name('kategori.index');
    Route::post('/kategori', [KategoriSoalController::class, 'store'])->name('kategori.store');
    Route::put('/kategori/{kategori}', [KategoriSoalController::class, 'update'])->name('kategori.update');
    Route::delete('/kategori/{kategori}', [KategoriSoalController::class, 'destroy'])->name('kategori.destroy');

    // Bank Soal (Menggunakan Halaman Create & Edit Terpisah)
    Route::post('/soal/import', [SoalController::class, 'import'])->name('soal.import');
    Route::post('/soal/generate-ai', [SoalController::class, 'generateAi'])->name('soal.generate-ai');
    Route::resource('/soal', SoalController::class);

    // Manajemen Ujian
    Route::post('/ujian/{ujian}/publish', [AdminUjianController::class, 'publish'])->name('ujian.publish');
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
| 3. BREEZE AUTH ROUTES
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';
