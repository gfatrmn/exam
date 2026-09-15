<?php

namespace Tests\Feature;

use App\Models\KategoriSoal;
use App\Models\Peserta;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExamFreezeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_freeze_and_auto_compensate_time(): void
    {
        $admin = User::factory()->create();

        // 1. Setup Data Ujian & Peserta
        $kategori = KategoriSoal::create([
            'nama_kategori' => 'Logika Dasar',
            'kode_kategori' => 'LOGIKA',
        ]);

        $ujian = Ujian::create([
            'judul' => 'Ujian Seleksi Masuk',
            'kategori_soal_id' => $kategori->id,
            'durasi_menit' => 60,
            'jumlah_soal' => 20,
            'passing_grade' => 70,
            'is_published' => true,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHours(2),
        ]);

        $peserta = Peserta::create([
            'nomor_peserta' => 'P-001',
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'nomor_telepon' => '081234567890',
            'password' => bcrypt('password'),
        ]);

        $initialExpired = now()->addMinutes(45);

        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'peserta_id' => $peserta->id,
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(15),
            'expired_at' => $initialExpired,
        ]);

        // Pastikan gerbang awal terbuka
        Cache::forever('sistem_akses_ujian_buka', true);

        // 2. Admin Menutup Gerbang Akses Ujian (Trigger Freeze)
        $responseTutup = $this->actingAs($admin, 'web')
            ->post(route('admin.dashboard.toggle-ujian'));

        $responseTutup->assertRedirect();
        $this->assertFalse(Cache::get('sistem_akses_ujian_buka'));
        $this->assertNotNull(Cache::get('sistem_akses_ujian_ditutup_pada'));

        // Simulasikan ujian ditutup selama 600 detik (10 menit)
        $closedTimestamp = now()->subSeconds(600)->timestamp;
        Cache::forever('sistem_akses_ujian_ditutup_pada', $closedTimestamp);

        // 3. Admin Membuka Kembali Gerbang Akses (Trigger Unfreeze & Auto Compensation)
        $responseBuka = $this->actingAs($admin, 'web')
            ->post(route('admin.dashboard.toggle-ujian'));

        $responseBuka->assertRedirect();
        $this->assertTrue(Cache::get('sistem_akses_ujian_buka'));
        $this->assertNull(Cache::get('sistem_akses_ujian_ditutup_pada'));

        // 4. Verifikasi bahwa expired_at peserta bertambah secara otomatis (+600 detik)
        $attempt->refresh();
        $expectedExpired = $initialExpired->copy()->addSeconds(600);

        // Toleransi perbedaan 2 detik jika ada latency query
        $this->assertTrue(
            abs($attempt->expired_at->diffInSeconds($expectedExpired)) <= 2,
            'Waktu expired_at peserta seharusnya diperpanjang 600 detik'
        );

        // 5. Verifikasi Audit Log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ujian.freeze_access',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ujian.resume_access',
        ]);
    }
}
