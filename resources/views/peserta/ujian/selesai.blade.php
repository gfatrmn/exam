@extends('layouts.app')

@section('title', 'Ujian Selesai — ' . ($ujian->judul ?? 'Ringkasan Hasil'))

@section('content')
@php
    // Membaca data dari relation hasilUjian atau fallback ke object $attempt->hasilUjian
    $hasil = $attempt->hasilUjian ?? $hasilUjian ?? null;
    $nilai = $hasil->nilai ?? 0.00;
    $passingGrade = $ujian->passing_grade ?? 70.00;
    $isLulus = $hasil ? ($hasil->status === 'lulus') : ($nilai >= $passingGrade);

    $totalSoal = $hasil->jumlah_soal ?? ($ujian->jumlah_soal ?? 0);
    $jumlahBenar = $hasil->jumlah_benar ?? 0;
    $jumlahSalah = $hasil->jumlah_salah ?? 0;
    $jumlahKosong = $hasil->jumlah_kosong ?? max(0, $totalSoal - ($jumlahBenar + $jumlahSalah));
@endphp

<div class="max-w-3xl mx-auto space-y-6 py-6">

    <!-- HERO CARD HASIL UJIAN -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-10 shadow-sm text-center space-y-6">

        <!-- ICON STATUS LULUS / TIDAK LULUS -->
        <div class="flex justify-center">
            @if ($isLulus)
                <div class="w-20 h-20 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center border-4 border-emerald-100 shadow-inner">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            @else
                <div class="w-20 h-20 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center border-4 border-rose-100 shadow-inner">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
            @endif
        </div>

        <!-- UCAPAN & JUDUL UJIAN -->
        <div class="space-y-1.5">
            <span class="px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $isLulus ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                {{ $isLulus ? 'Selamat! Anda Lulus' : 'Belum Memenuhi Syarat' }}
            </span>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight pt-2">
                {{ $ujian->judul ?? 'Ujian Seleksi' }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto leading-relaxed">
                Terima kasih telah menyelesaikan ujian ini. Seluruh jawaban Anda telah berhasil disimpan dan dihitung secara otomatis oleh sistem.
            </p>
        </div>

        <!-- STATISTIK NILAI & JAWABAN -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4 border-t border-slate-100 text-left">

            <!-- SKOR AKHIR -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/60">
                <span class="text-[11px] font-semibold text-slate-400 block uppercase tracking-wider">Nilai Akhir</span>
                <span class="text-lg sm:text-2xl font-extrabold text-indigo-600">
                    {{ number_format((float) $nilai, 1) }}
                </span>
            </div>

            <!-- TOTAL SOAL -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/60">
                <span class="text-[11px] font-semibold text-slate-400 block uppercase tracking-wider">Total Soal</span>
                <span class="text-lg sm:text-2xl font-extrabold text-slate-800">
                    {{ $totalSoal }}
                </span>
            </div>

            <!-- JAWABAN BENAR -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/60">
                <span class="text-[11px] font-semibold text-slate-400 block uppercase tracking-wider">Benar</span>
                <span class="text-lg sm:text-2xl font-extrabold text-emerald-600">
                    {{ $jumlahBenar }}
                </span>
            </div>

            <!-- JAWABAN SALAH / KOSONG -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/60">
                <span class="text-[11px] font-semibold text-slate-400 block uppercase tracking-wider">Salah / Kosong</span>
                <span class="text-lg sm:text-2xl font-extrabold text-rose-600">
                    {{ $jumlahSalah + $jumlahKosong }}
                </span>
            </div>

        </div>

        <!-- DETAIL KETERANGAN -->
        <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-100 text-xs text-indigo-900 leading-relaxed text-left flex items-start gap-3">
            <svg class="w-5 h-5 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="font-bold">Informasi Hasil Ujian:</p>
                <p class="text-indigo-800/90 mt-0.5">
                    Hasil ujian ini telah dicatat secara permanen pada sistem. Nilai ambang batas kelulusan untuk ujian ini adalah <strong>{{ number_format($passingGrade, 0) }}</strong>.
                </p>
            </div>
        </div>

        <!-- ACTION BUTTON -->
        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="{{ route('peserta.dashboard') }}"
               class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition-all flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

    </div>

</div>
@endsection
