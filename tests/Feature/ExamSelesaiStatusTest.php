<?php

namespace Tests\Feature;

use App\Models\HasilUjian;
use App\Models\KategoriSoal;
use App\Models\Peserta;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSelesaiStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_peserta_lulus_kebijakan_displays_appropriate_badge_and_notice(): void
    {
        $kategori = KategoriSoal::create([
            'nama_kategori' => 'Umum',
            'kode_kategori' => 'UMUM',
        ]);

        $ujian = Ujian::create([
            'judul' => 'Ujian Masuk',
            'kategori_soal_id' => $kategori->id,
            'durasi_menit' => 60,
            'jumlah_soal' => 10,
            'passing_grade' => 70,
            'is_published' => true,
            'tampilkan_nilai' => true,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);

        $peserta = Peserta::create([
            'nomor_peserta' => 'P-001',
            'nama_lengkap' => 'Peserta Uji',
            'email' => 'peserta@example.com',
            'nomor_telepon' => '081234567890',
            'password' => bcrypt('password'),
        ]);

        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'peserta_id' => $peserta->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now(),
        ]);

        // Nilai 17 (di bawah passing grade 70), tapi status diset 'lulus' oleh kebijakan admin
        HasilUjian::create([
            'ujian_peserta_id' => $attempt->id,
            'jumlah_soal' => 10,
            'jumlah_dijawab' => 10,
            'jumlah_benar' => 2,
            'jumlah_salah' => 8,
            'jumlah_kosong' => 0,
            'total_bobot' => 100,
            'nilai' => 17.00,
            'status' => 'lulus',
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now(),
            'durasi_pengerjaan' => 30,
        ]);

        $response = $this->actingAs($peserta, 'peserta')
            ->get(route('peserta.ujian.selesai', $ujian->id));

        $response->assertStatus(200);
        $response->assertSee('Selamat! Anda Dinyatakan Lulus');
        $response->assertSee('LULUS (KEBIJAKAN)');
        $response->assertSee('Status kelulusan Anda ditetapkan berdasarkan pertimbangan khusus atau kebijakan panitia ujian.');
        $response->assertDontSee('Anda telah berhasil memenuhi nilai minimum kelulusan ujian ini.');
    }

    public function test_peserta_lulus_murni_displays_standard_success_message(): void
    {
        $kategori = KategoriSoal::create([
            'nama_kategori' => 'Umum',
            'kode_kategori' => 'UMUM',
        ]);

        $ujian = Ujian::create([
            'judul' => 'Ujian Masuk',
            'kategori_soal_id' => $kategori->id,
            'durasi_menit' => 60,
            'jumlah_soal' => 10,
            'passing_grade' => 70,
            'is_published' => true,
            'tampilkan_nilai' => true,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);

        $peserta = Peserta::create([
            'nomor_peserta' => 'P-002',
            'nama_lengkap' => 'Peserta Dua',
            'email' => 'peserta2@example.com',
            'nomor_telepon' => '081234567891',
            'password' => bcrypt('password'),
        ]);

        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'peserta_id' => $peserta->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now(),
        ]);

        // Nilai 85 (memenuhi passing grade 70)
        HasilUjian::create([
            'ujian_peserta_id' => $attempt->id,
            'jumlah_soal' => 10,
            'jumlah_dijawab' => 10,
            'jumlah_benar' => 9,
            'jumlah_salah' => 1,
            'jumlah_kosong' => 0,
            'total_bobot' => 100,
            'nilai' => 85.00,
            'status' => 'lulus',
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now(),
            'durasi_pengerjaan' => 30,
        ]);

        $response = $this->actingAs($peserta, 'peserta')
            ->get(route('peserta.ujian.selesai', $ujian->id));

        $response->assertStatus(200);
        $response->assertSee('Selamat! Anda Lulus');
        $response->assertSee('Anda telah berhasil memenuhi nilai minimum kelulusan ujian ini.');
        $response->assertDontSee('LULUS (KEBIJAKAN)');
    }

    public function test_peserta_tidak_lulus_displays_unpassed_message(): void
    {
        $kategori = KategoriSoal::create([
            'nama_kategori' => 'Umum',
            'kode_kategori' => 'UMUM',
        ]);

        $ujian = Ujian::create([
            'judul' => 'Ujian Masuk',
            'kategori_soal_id' => $kategori->id,
            'durasi_menit' => 60,
            'jumlah_soal' => 10,
            'passing_grade' => 70,
            'is_published' => true,
            'tampilkan_nilai' => true,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);

        $peserta = Peserta::create([
            'nomor_peserta' => 'P-003',
            'nama_lengkap' => 'Peserta Tiga',
            'email' => 'peserta3@example.com',
            'nomor_telepon' => '081234567892',
            'password' => bcrypt('password'),
        ]);

        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'peserta_id' => $peserta->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now(),
        ]);

        HasilUjian::create([
            'ujian_peserta_id' => $attempt->id,
            'jumlah_soal' => 10,
            'jumlah_dijawab' => 10,
            'jumlah_benar' => 2,
            'jumlah_salah' => 8,
            'jumlah_kosong' => 0,
            'total_bobot' => 100,
            'nilai' => 17.00,
            'status' => 'tidak_lulus',
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now(),
            'durasi_pengerjaan' => 30,
        ]);

        $response = $this->actingAs($peserta, 'peserta')
            ->get(route('peserta.ujian.selesai', $ujian->id));

        $response->assertStatus(200);
        $response->assertSee('Belum Lulus');
        $response->assertSee('TIDAK LULUS');
        $response->assertDontSee('Selamat! Anda Dinyatakan Lulus');
        $response->assertDontSee('LULUS (KEBIJAKAN)');
    }
}
