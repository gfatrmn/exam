<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiQuestionGenerator
{
    /**
     * Mengirim prompt ke Gemini API versi 3.6 Flash dan mengembalikan array data soal.
     */
    public static function generate(string $topik, string $kodeKategori, int $jumlah = 10): array
    {
        // 1. Ambil API Key dari .env atau config
        $apiKey = env('GEMINI_API_KEY') ?: config('services.gemini.api_key');

        if (empty($apiKey)) {
            Log::error('Gemini AI Error: GEMINI_API_KEY tidak terdeteksi di file .env');
            throw new \Exception('API Key Gemini belum diisi di file .env projek Anda! Tambahkan GEMINI_API_KEY=xxx di .env');
        }

        // 2. Gunakan Public Model ID Resmi: gemini-3.6-flash
        $model = 'gemini-3.6-flash';
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . trim($apiKey);

        // 3. Susun Prompt secara presisi
        $prompt = "Buatkan {$jumlah} butir soal pilihan ganda tentang topik '{$topik}'. "
            . "Output WAJIB berupa JSON array murni tanpa format markdown seperti ```json. "
            . "Setiap objek harus mengandung kunci berikut: "
            . "'kode_kategori' (isi persis '{$kodeKategori}'), "
            . "'pertanyaan' (string), "
            . "'opsi_a' (string), 'opsi_b' (string), 'opsi_c' (string), 'opsi_d' (string), 'opsi_e' (string), "
            . "'kunci_jawaban' (hanya satu huruf kecil: 'a', 'b', 'c', 'd', atau 'e'), "
            . "'pembahasan' (string penjelasan singkat), "
            . "'bobot_nilai' (integer, default 1).";

        try {
            // 4. Eksekusi Request HTTP Client
            $response = Http::withoutVerifying() // Mencegah cURL SSL issue lokal Laragon
                ->timeout(120) // Timeout 120 detik untuk merancang hingga 50 soal
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'response_mime_type' => 'application/json', // Memaksa output JSON
                    ]
                ]);

            if ($response->successful()) {
                $rawText =$response->json('candidates.0.content.parts.0.text');

                // Cleansing string JSON
                $cleanedText = trim($rawText);$cleanedText = preg_replace('/^```json\s*/i', '', $cleanedText);
                $cleanedText = preg_replace('/^```\s*/i', '', $cleanedText);$cleanedText = preg_replace('/\s*```$/i', '', $cleanedText);

                $data = json_decode($cleanedText, true);

                return is_array($data) ? $data : [];
            }

            // Jika API mengembalikan status error (e.g. Invalid Key)
            $errorMessage = $response->json('error.message') ?? $response->body();
            Log::error('Gemini API Error Response [' . $response->status() . ']: ' . $errorMessage);

            throw new \Exception('API Gemini [' . $response->status() . ']: ' . $errorMessage);

        } catch (\Exception $e) {
            Log::error('Exception Gemini AI: ' . $e->getMessage());
            throw $e;
        }
    }
}
