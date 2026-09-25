<?php

namespace Tests\Feature;

use App\Models\HasilUjian;
use App\Models\Jawaban;
use App\Models\KategoriSoal;
use App\Models\Peserta;
use App\Models\PilihanJawaban;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\UjianSoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasilUjianEvaluasiSoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_lembar_evaluasi_shows_all_questions_including_unanswered_ones(): void
    {
        $admin = User::factory()->create();

        $kategori = KategoriSoal::create([
            'nama_kategori' => 'Matematika',
            'kode_kategori' => 'MTK',
        ]);

        $ujian = Ujian::create([
            'judul' => 'Ujian Akhir Semester',
            'kategori_soal_id' => $kategori->id,
            'durasi_menit' => 60,
            'jumlah_soal' => 3,
            'passing_grade' => 70,
            'is_published' => true,
            'tampilkan_nilai' => true,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHours(2),
        ]);

        $peserta = Peserta::create([
            'nomor_peserta' => 'PES-101',
            'nama_lengkap' => 'Ahmad Santoso',
            'email' => 'ahmad@example.com',
            'nomor_telepon' => '08111222333',
            'password' => bcrypt('password'),
        ]);

        // Buat 3 soal
        $soal1 = Soal::create([
            'kategori_soal_id' => $kategori->id,
            'pertanyaan' => 'Pertanyaan Soal Pertama Benar',
            'bobot_nilai' => 5,
        ]);
        $opsi1A = PilihanJawaban::create(['soal_id' => $soal1->id, 'teks_pilihan' => 'Kunci Benar S1', 'is_jawaban_benar' => true]);
        $opsi1B = PilihanJawaban::create(['soal_id' => $soal1->id, 'teks_pilihan' => 'Opsi Salah S1', 'is_jawaban_benar' => false]);

        $soal2 = Soal::create([
            'kategori_soal_id' => $kategori->id,
            'pertanyaan' => 'Pertanyaan Soal Kedua Salah',
            'bobot_nilai' => 5,
        ]);
        $opsi2A = PilihanJawaban::create(['soal_id' => $soal2->id, 'teks_pilihan' => 'Kunci Benar S2', 'is_jawaban_benar' => true]);
        $opsi2B = PilihanJawaban::create(['soal_id' => $soal2->id, 'teks_pilihan' => 'Opsi Salah S2', 'is_jawaban_benar' => false]);

        $soal3 = Soal::create([
            'kategori_soal_id' => $kategori->id,
            'pertanyaan' => 'Pertanyaan Soal Ketiga Dikosongkan',
            'bobot_nilai' => 5,
        ]);
        $opsi3A = PilihanJawaban::create(['soal_id' => $soal3->id, 'teks_pilihan' => 'Kunci Benar S3', 'is_jawaban_benar' => true]);
        $opsi3B = PilihanJawaban::create(['soal_id' => $soal3->id, 'teks_pilihan' => 'Opsi Salah S3', 'is_jawaban_benar' => false]);

        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'peserta_id' => $peserta->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now(),
        ]);

        // Rekam susunan soal di ujian_soals
        UjianSoal::create([
            'ujian_peserta_id' => $attempt->id,
            'soal_id' => $soal1->id,
            'urutan_soal' => 1,
            'urutan_pilihan_ids' => [$opsi1A->id, $opsi1B->id],
        ]);
        UjianSoal::create([
            'ujian_peserta_id' => $attempt->id,
            'soal_id' => $soal2->id,
            'urutan_soal' => 2,
            'urutan_pilihan_ids' => [$opsi2A->id, $opsi2B->id],
        ]);
        UjianSoal::create([
            'ujian_peserta_id' => $attempt->id,
            'soal_id' => $soal3->id,
            'urutan_soal' => 3,
            'urutan_pilihan_ids' => [$opsi3A->id, $opsi3B->id],
        ]);

        // Peserta hanya menjawab soal 1 (benar) dan soal 2 (salah). Soal 3 tidak dijawab.
        Jawaban::create([
            'ujian_peserta_id' => $attempt->id,
            'soal_id' => $soal1->id,
            'pilihan_jawaban_id' => $opsi1A->id,
            'is_correct' => true,
            'bobot_diperoleh' => 5,
        ]);
        Jawaban::create([
            'ujian_peserta_id' => $attempt->id,
            'soal_id' => $soal2->id,
            'pilihan_jawaban_id' => $opsi2B->id,
            'is_correct' => false,
            'bobot_diperoleh' => 0,
        ]);

        $hasil = HasilUjian::create([
            'ujian_peserta_id' => $attempt->id,
            'jumlah_soal' => 3,
            'jumlah_dijawab' => 2,
            'jumlah_benar' => 1,
            'jumlah_salah' => 1,
            'jumlah_kosong' => 1,
            'total_bobot' => 5.00,
            'nilai' => 33.33,
            'status' => 'tidak_lulus',
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now(),
            'durasi_pengerjaan' => 1800,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.hasil.show', $hasil->id));

        $response->assertOk();

        // Verifikasi semua soal muncul di lembar evaluasi
        $response->assertSee('Pertanyaan Soal Pertama Benar');
        $response->assertSee('Pertanyaan Soal Kedua Salah');
        $response->assertSee('Pertanyaan Soal Ketiga Dikosongkan');

        // Verifikasi urutan dan status nomor soal
        $response->assertSee('Soal No. 1');
        $response->assertSee('Soal No. 2');
        $response->assertSee('Soal No. 3');

        // Verifikasi label status
        $response->assertSee('✓ Benar');
        $response->assertSee('✕ Salah');
        $response->assertSee('Tidak Dijawab');

        // Verifikasi opsi jawaban soal yang tidak dijawab tetap ditampilkan beserta kuncinya
        $response->assertSee('Kunci Benar S3');
        $response->assertSee('Opsi Salah S3');
    }
}
