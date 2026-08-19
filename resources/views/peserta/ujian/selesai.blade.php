@extends('layouts.app')

@section('title', 'Ujian Selesai — ' . ($ujian->judul ?? 'Ringkasan Hasil'))

@section('content')
@php
    // BACA DATA HASIL & STATISTIK UJIAN
    $hasil = $attempt->hasilUjian ?? $hasilUjian ?? null;
    $nilai = $hasil->nilai ?? 0.00;
    $passingGrade = $ujian->passing_grade ?? 75.00;
    $isLulus = $hasil ? ($hasil->status === 'lulus') : ($nilai >= $passingGrade);

    $totalSoal = $hasil->jumlah_soal ?? ($ujian->jumlah_soal ?? 0);
    $jumlahBenar = $hasil->jumlah_benar ?? 0;
    $jumlahSalah = $hasil->jumlah_salah ?? 0;
    $jumlahKosong = $hasil->jumlah_kosong ?? max(0, $totalSoal - ($jumlahBenar + $jumlahSalah));

    // Persentase Progress Bar (Clamped max 100%)
    $progressPercent = min(100, max(0, (float) $nilai));
    $passingPercent = min(100, max(0, (float) $passingGrade));

    // Status Rilis Nilai dari Admin
    $isNilaiDirilis = $isNilaiDirilis ?? ($ujian->tampilkan_nilai ?? false);

    // Format Waktu Selesai
    $waktuSelesaiFormatted = isset($attempt->waktu_selesai)
        ? \Carbon\Carbon::parse($attempt->waktu_selesai)->translatedFormat('d F Y, H:i')
        : now()->translatedFormat('d F Y, H:i');

    // Waktu Pengerjaan
    $waktuPengerjaan = '—';
    if (isset($attempt->waktu_mulai) && isset($attempt->waktu_selesai)) {
        $menit = \Carbon\Carbon::parse($attempt->waktu_mulai)->diffInMinutes(\Carbon\Carbon::parse($attempt->waktu_selesai));
        $waktuPengerjaan = $menit . ' Menit';
    } elseif (isset($ujian->durasi_menit)) {
        $waktuPengerjaan = $ujian->durasi_menit . ' Menit';
    }
@endphp

<!-- MATERIAL SYMBOLS & GOOGLE FONTS -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
</style>

<div class="flex-grow py-8 px-4 sm:px-6 flex justify-center items-start">
    <div class="w-full max-w-[700px] bg-white rounded-[16px] border border-[#E2E8F0] shadow-[0px_4px_12px_rgba(0,0,0,0.05)] p-6 md:p-[32px] flex flex-col items-center text-center relative overflow-hidden">

        @if (!$isNilaiDirilis)
            <!-- ========================================== -->
            <!-- KONDISI 1: MENUNGGU NILAI DIRILIS          -->
            <!-- ========================================== -->
            <div class="absolute top-0 left-0 w-full h-32 bg-gradient-to-b from-amber-100/40 to-transparent pointer-events-none rounded-t-[16px]"></div>

            <div class="flex flex-col items-center text-center relative z-10 mb-8 w-full">
                <!-- Large Amber Icon -->
                <div class="w-20 h-20 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center mb-5 border border-amber-200">
                    <span class="material-symbols-outlined text-[42px]">hourglass_top</span>
                </div>

                <!-- Status Badge -->
                <div class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 px-3 py-1 rounded-full border border-amber-200 text-xs font-semibold mb-3">
                    <span class="material-symbols-outlined text-[16px]">pending</span>
                    <span class="uppercase tracking-wider">Menunggu Nilai</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-1">
                    Ujian Berhasil Diselesaikan
                </h1>
                <h2 class="text-base font-medium text-slate-500 mb-3">
                    Nilai Anda Sedang Diproses
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 max-w-lg leading-relaxed">
                    Jawaban Anda telah berhasil dikirim dan tersimpan. Nilai ujian sedang diproses oleh sistem. Silakan kembali lagi setelah nilai resmi dirilis oleh administrator.
                </p>
            </div>

            <!-- Bento Grid Info -->
            <div class="w-full grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-8 text-left">
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">assignment</span>
                    </div>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Nama Ujian</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $ujian->judul ?? 'Ujian Seleksi' }}</div>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-slate-200/80 text-slate-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">event_available</span>
                    </div>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Tanggal Selesai</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $waktuSelesaiFormatted }}</div>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-slate-200/80 text-slate-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">format_list_numbered</span>
                    </div>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Jumlah Soal</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $totalSoal }} Soal</div>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-slate-200/80 text-slate-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">timer</span>
                    </div>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Waktu Pengerjaan</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $waktuPengerjaan }}</div>
                    </div>
                </div>
            </div>

            <!-- Notice & Actions -->
            <div class="w-full border-t border-slate-100 pt-6 space-y-6">
                <div class="flex items-start gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200/80 border-dashed text-left">
                    <span class="material-symbols-outlined text-slate-500 shrink-0 text-[20px]">info</span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Anda akan dapat melihat rincian skor dan evaluasi ujian setelah nilai resmi dipublikasikan oleh pihak penyelenggara.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 justify-center w-full">
                    <a href="{{ route('peserta.dashboard') }}" class="px-6 py-3 bg-indigo-600 text-white font-semibold text-xs rounded-lg hover:bg-indigo-700 transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">home</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                    <button type="button" onclick="window.location.reload()" class="px-6 py-3 bg-transparent border border-slate-300 text-indigo-600 font-semibold text-xs rounded-lg hover:bg-slate-50 transition-colors flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">refresh</span>
                        <span>Refresh Status</span>
                    </button>
                </div>
            </div>

        @elseif ($isLulus)
            <!-- ========================================== -->
            <!-- KONDISI 2: HASIL LULUS                     -->
            <!-- ========================================== -->
            <div class="w-20 h-20 bg-[#ECFDF5] rounded-full flex items-center justify-center mb-5 border-[4px] border-[#D1FAE5]">
                <span class="material-symbols-outlined text-[40px] text-[#10B981]">check_circle</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-2">Selamat! Anda Lulus</h1>
            <p class="text-xs sm:text-sm text-slate-500 mb-8 max-w-md leading-relaxed">
                Anda telah berhasil memenuhi nilai minimum yang ditetapkan untuk ujian ini.
            </p>

            <!-- Score Section -->
            <div class="w-full bg-slate-50 rounded-xl p-5 sm:p-6 mb-8 border border-slate-200/80 relative overflow-hidden text-left">
                <div class="absolute -right-10 -top-10 w-32 h-32 bg-[#10B981] opacity-10 rounded-full blur-xl pointer-events-none"></div>
                <div class="flex flex-col sm:flex-row justify-between items-center mb-4 z-10 relative gap-4">
                    <div class="flex flex-col items-center sm:items-start">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Nilai Anda</span>
                        <span class="text-4xl sm:text-5xl font-extrabold text-[#10B981] font-mono leading-none mt-1">
                            {{ number_format((float) $nilai, 0) }}
                        </span>
                    </div>

                    <div class="flex flex-col items-center sm:items-end">
                        <span class="px-3 py-1 bg-[#ECFDF5] text-[#065F46] text-xs font-bold rounded-full border border-[#A7F3D0] mb-1.5 inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">verified</span> LULUS
                        </span>
                        <span class="text-xs text-slate-500">Nilai Minimum Kelulusan: {{ number_format((float) $passingGrade, 0) }}</span>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="w-full bg-[#E2E8F0] h-2 rounded-full overflow-hidden relative">
                    <div class="absolute top-0 bottom-0 w-[2px] bg-slate-600 opacity-40 z-10" style="left: {{ $passingPercent }}%;"></div>
                    <div class="h-full bg-[#10B981] rounded-full transition-all duration-1000 ease-out" style="width: {{ $progressPercent }}%;"></div>
                </div>
            </div>

            <!-- Exam Info Grid -->
            <div class="w-full grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-8 text-left">
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3">
                    <span class="material-symbols-outlined text-indigo-600 mt-0.5">assignment</span>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Nama Ujian</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $ujian->judul ?? 'Ujian Seleksi' }}</div>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3">
                    <span class="material-symbols-outlined text-indigo-600 mt-0.5">calendar_today</span>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Tanggal Selesai</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $waktuSelesaiFormatted }}</div>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3">
                    <span class="material-symbols-outlined text-indigo-600 mt-0.5">format_list_numbered</span>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Jumlah Soal</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $totalSoal }} Soal</div>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 flex items-start gap-3">
                    <span class="material-symbols-outlined text-indigo-600 mt-0.5">timer</span>
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 mb-0.5">Waktu Pengerjaan</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-800">{{ $waktuPengerjaan }}</div>
                    </div>
                </div>
            </div>

            <p class="w-full text-xs text-slate-500 mb-8 bg-slate-50 p-4 rounded-xl border border-slate-200/80 border-dashed text-left">
                Terima kasih telah mengikuti ujian. Informasi tahap selanjutnya akan disampaikan oleh pihak penyelenggara.
            </p>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-3 w-full justify-center">
                <a href="{{ route('peserta.dashboard') }}" class="px-6 py-3 bg-indigo-600 text-white font-semibold text-xs rounded-lg hover:bg-indigo-700 transition-colors shadow-sm cursor-pointer whitespace-nowrap">
                    Kembali ke Beranda
                </a>
            </div>

        @else
            <!-- ========================================== -->
            <!-- KONDISI 3: HASIL TIDAK LULUS               -->
            <!-- ========================================== -->
            <div class="w-20 h-20 rounded-full bg-rose-100 flex items-center justify-center mb-5 border-[4px] border-rose-200">
                <span class="material-symbols-outlined text-4xl text-rose-600">cancel</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-2">Belum Lulus</h1>
            <p class="text-xs sm:text-sm text-slate-500 mb-8 max-w-md leading-relaxed">
                Nilai Anda belum mencapai nilai minimum yang ditetapkan untuk ujian ini.
            </p>

            <!-- Score Visualization -->
            <div class="w-full bg-slate-50 rounded-xl p-5 sm:p-6 mb-8 border border-slate-200/80 text-left">
                <div class="flex justify-between items-end mb-4">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 block uppercase tracking-wider mb-0.5">Nilai Anda</span>
                        <span class="text-4xl sm:text-5xl font-extrabold text-rose-600 leading-none font-mono">
                            {{ number_format((float) $nilai, 0) }}
                        </span>
                    </div>

                    <div class="text-right">
                        <span class="text-[11px] font-bold text-slate-400 block uppercase tracking-wider mb-0.5">Nilai Minimum Kelulusan</span>
                        <span class="text-lg sm:text-2xl font-bold text-slate-800 leading-none font-mono">
                            {{ number_format((float) $passingGrade, 0) }}
                        </span>
                    </div>
                </div>

                <!-- Progress Bar Container -->
                <div class="relative h-2 bg-slate-200 rounded-full overflow-hidden w-full">
                    <div class="absolute top-0 bottom-0 left-[{{ $passingPercent }}%] w-0.5 bg-slate-600 z-10"></div>
                    <div class="absolute top-0 left-0 h-full bg-rose-600 rounded-full" style="width: {{ $progressPercent }}%;"></div>
                </div>
            </div>

            <!-- Status Badge -->
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-rose-100 text-rose-700 text-xs font-bold uppercase tracking-wider mb-8 border border-rose-200">
                Tidak Lulus
            </div>

            <!-- Exam Details Grid -->
            <div class="w-full grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-8 text-left">
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80">
                    <span class="text-[11px] font-medium text-slate-400 block mb-0.5">Nama Ujian</span>
                    <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $ujian->judul ?? 'Ujian Seleksi' }}</span>
                </div>

                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80">
                    <span class="text-[11px] font-medium text-slate-400 block mb-0.5">Tanggal Selesai</span>
                    <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $waktuSelesaiFormatted }}</span>
                </div>

                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80">
                    <span class="text-[11px] font-medium text-slate-400 block mb-0.5">Jumlah Soal</span>
                    <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $totalSoal }} Soal</span>
                </div>

                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80">
                    <span class="text-[11px] font-medium text-slate-400 block mb-0.5">Waktu Pengerjaan</span>
                    <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $waktuPengerjaan }}</span>
                </div>
            </div>

            <!-- Actions -->
            <div class="w-full flex flex-col sm:flex-row gap-3 justify-center mb-6">
                <a href="{{ route('peserta.dashboard') }}" class="px-6 py-3 bg-indigo-600 text-white rounded-lg text-xs font-semibold hover:bg-indigo-700 transition-colors flex-1 sm:flex-none cursor-pointer">
                    Kembali ke Beranda
                </a>
            </div>

            <p class="text-xs text-slate-500">
                Terima kasih telah mengikuti ujian. Silakan perhatikan informasi selanjutnya dari pihak penyelenggara.
            </p>
        @endif

    </div>
</div>
@endsection
