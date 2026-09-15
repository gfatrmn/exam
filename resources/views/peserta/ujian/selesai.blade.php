@extends('layouts.app')

@section('title', 'Ujian Selesai — ' . ($ujian->judul ?? 'Ringkasan Hasil'))

@section('content')
@php
    $hasil = $hasil ?? $attempt->hasilUjian ?? $hasilUjian ?? null;
    $nilai = (float) ($hasil->nilai ?? 0.00);
    $passingGrade = (float) ($ujian->passing_grade ?? 75.00);
    $isLulus = $hasil ? (strtolower($hasil->status ?? '') === 'lulus') : ($nilai >= $passingGrade);
    $isLulusKebijakan = $isLulus && ($nilai < $passingGrade);

    $totalSoal = (int) ($hasil->jumlah_soal ?? ($ujian->jumlah_soal ?? 0));
    $progressPercent = min(100, max(0, $nilai));
    $passingPercent = min(100, max(0, $passingGrade));

    $isNilaiDirilis = (bool) ($isNilaiDirilis ?? ($ujian->tampilkan_nilai ?? false));

    $waktuSelesaiRaw = $attempt->submitted_at ?? $attempt->waktu_selesai ?? $hasil->waktu_selesai ?? null;
    $waktuSelesaiFormatted = $waktuSelesaiRaw
        ? \Carbon\Carbon::parse($waktuSelesaiRaw)->translatedFormat('d F Y, H:i')
        : now()->translatedFormat('d F Y, H:i');

    $waktuPengerjaan = '—';
    if (isset($hasil) && ! empty($hasil->durasi_pengerjaan)) {
        // durasi_pengerjaan disimpan dalam detik; konversi ke menit bulat
        $totalDetik = (int) abs($hasil->durasi_pengerjaan);
        $menit = (int) floor($totalDetik / 60);
        $detik = $totalDetik % 60;
        $waktuPengerjaan = $detik > 0 ? "{$menit} Mnt {$detik} Dtk" : "{$menit} Menit";
    } elseif ($attempt->started_at && $attempt->submitted_at) {
        $totalDetik = (int) abs($attempt->started_at->diffInSeconds($attempt->submitted_at));
        $menit = (int) floor($totalDetik / 60);
        $detik = $totalDetik % 60;
        $waktuPengerjaan = $detik > 0 ? "{$menit} Mnt {$detik} Dtk" : "{$menit} Menit";
    } elseif (isset($ujian->durasi_menit)) {
        $waktuPengerjaan = (int) $ujian->durasi_menit . ' Menit';
    }
@endphp

<div class="flex-grow py-4 px-3 sm:px-4 flex justify-center items-center min-h-[calc(100vh-80px)]">
    <div class="w-full max-w-[580px] bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 flex flex-col items-center text-center relative overflow-hidden">

        @if (!$isNilaiDirilis)
            <!-- ========================================== -->
            <!-- KONDISI 1: MENUNGGU NILAI DIRILIS          -->
            <!-- ========================================== -->
            <div class="w-28 sm:w-32 h-auto mb-2">
                <img src="{{ asset('images/undraw_pending-approval_6cdu.png') }}" alt="Menunggu Nilai" class="w-full h-auto object-contain">
            </div>

            <div class="inline-flex items-center gap-1 bg-amber-50 text-amber-800 px-2.5 py-0.5 rounded-full border border-amber-200 text-[10px] font-bold uppercase tracking-wider mb-2">
                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Menunggu Nilai</span>
            </div>

            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mb-1">Ujian Berhasil Diselesaikan</h1>
            <p class="text-xs text-slate-500 mb-4 max-w-sm leading-snug">
                Jawaban Anda telah tersimpan. Nilai ujian sedang diproses dan akan dirilis oleh administrator.
            </p>

            <!-- Grid Info Ringkas -->
            <div class="w-full grid grid-cols-2 gap-2 mb-4 text-left">
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Nama Ujian</span>
                    <span class="text-xs font-semibold text-slate-800 truncate block">{{ $ujian->judul ?? 'Ujian' }}</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Tanggal Selesai</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $waktuSelesaiFormatted }}</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Jumlah Soal</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $totalSoal }} Soal</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Waktu Pengerjaan</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $waktuPengerjaan }}</span>
                </div>
            </div>

            <div class="flex gap-2 justify-center w-full mb-2">
                                <a href="{{ route('peserta.dashboard') }}" class="px-5 py-2 bg-brand-primary hover:bg-brand-primary-dark text-white font-semibold text-xs rounded-xl transition cursor-pointer">
                    Kembali ke Beranda
                </a>
            </div>

        @elseif ($isLulus)
            <div class="w-28 sm:w-32 h-auto mb-2">
                <img src="{{ asset('images/undraw_done_erdp.png') }}" alt="Ujian Lulus" class="w-full h-auto object-contain">
            </div>

            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mb-1">
                {{ $isLulusKebijakan ? 'Selamat! Anda Dinyatakan Lulus' : 'Selamat! Anda Lulus' }}
            </h1>
            <p class="text-xs text-slate-500 mb-4 max-w-sm leading-snug">
                @if ($isLulusKebijakan)
                    Berdasarkan peninjauan dan pertimbangan khusus panitia penyelenggara, Anda dinyatakan memenuhi kriteria kelulusan ujian ini.
                @else
                    Anda telah berhasil memenuhi nilai minimum kelulusan ujian ini.
                @endif
            </p>

            <!-- Card Nilai Compact -->
            <div class="w-full bg-slate-50 rounded-xl p-3.5 mb-3 border border-slate-200/80 text-left">
                <div class="flex justify-between items-end mb-2">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 block uppercase tracking-wider">Nilai Anda</span>
                        <span class="text-3xl font-extrabold text-emerald-600 font-mono leading-none">
                            {{ number_format((float) $nilai, 0) }}
                        </span>
                    </div>
                    <div class="text-right">
                        <span class="px-2.5 py-0.5 {{ $isLulusKebijakan ? 'bg-teal-50 text-teal-800 border-teal-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200' }} text-[10px] font-bold rounded-full border inline-block mb-1">
                            {{ $isLulusKebijakan ? 'LULUS (KEBIJAKAN)' : 'LULUS' }}
                        </span>
                        <span class="text-[11px] text-slate-500 block">Minimum: {{ number_format((float) $passingGrade, 0) }}</span>
                    </div>
                </div>
                <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative">
                    <div class="absolute top-0 bottom-0 w-0.5 bg-slate-600 z-10" style="left: {{ $passingPercent }}%;"></div>
                    <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $progressPercent }}%;"></div>
                </div>

                @if ($isLulusKebijakan)
                    <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-start gap-2 text-slate-600 text-[11px] leading-relaxed">
                        <svg class="w-4 h-4 text-teal-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Status kelulusan Anda ditetapkan berdasarkan pertimbangan khusus atau kebijakan panitia ujian.</span>
                    </div>
                @endif
            </div>

            <!-- Grid Info Ringkas -->
            <div class="w-full grid grid-cols-2 gap-2 mb-4 text-left">
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Nama Ujian</span>
                    <span class="text-xs font-semibold text-slate-800 truncate block">{{ $ujian->judul ?? 'Ujian' }}</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Tanggal Selesai</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $waktuSelesaiFormatted }}</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Jumlah Soal</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $totalSoal }} Soal</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Waktu Pengerjaan</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $waktuPengerjaan }}</span>
                </div>
            </div>

            <a href="{{ route('peserta.dashboard') }}" class="px-6 py-2.5 bg-brand-primary hover:bg-brand-primary-dark text-white font-semibold text-xs rounded-xl transition cursor-pointer mb-2">
                Kembali ke Beranda
            </a>

        @else
            <!-- ========================================== -->
            <!-- KONDISI 3: HASIL TIDAK LULUS               -->
            <!-- ========================================== -->
            <div class="w-28 sm:w-32 h-auto mb-2">
                <img src="{{ asset('images/undraw_cancel_7zdh.png') }}" alt="Ujian Tidak Lulus" class="w-full h-auto object-contain">
            </div>

            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mb-1">Belum Lulus</h1>
            <p class="text-xs text-slate-500 mb-4 max-w-sm leading-snug">
                Nilai Anda belum mencapai nilai minimum yang ditetapkan untuk ujian ini.
            </p>

            <!-- Card Nilai Compact -->
            <div class="w-full bg-slate-50 rounded-xl p-3.5 mb-3 border border-slate-200/80 text-left">
                <div class="flex justify-between items-end mb-2">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 block uppercase tracking-wider">Nilai Anda</span>
                        <span class="text-3xl font-extrabold text-rose-600 font-mono leading-none">
                            {{ number_format((float) $nilai, 0) }}
                        </span>
                    </div>
                    <div class="text-right">
                        <span class="px-2.5 py-0.5 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-full border border-rose-200 inline-block mb-1">
                            TIDAK LULUS
                        </span>
                        <span class="text-[11px] text-slate-500 block">Minimum: {{ number_format((float) $passingGrade, 0) }}</span>
                    </div>
                </div>
                <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative">
                    <div class="absolute top-0 bottom-0 w-0.5 bg-slate-600 z-10" style="left: {{ $passingPercent }}%;"></div>
                    <div class="h-full bg-rose-600 rounded-full" style="width: {{ $progressPercent }}%;"></div>
                </div>
            </div>

            <!-- Grid Info Ringkas -->
            <div class="w-full grid grid-cols-2 gap-2 mb-4 text-left">
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Nama Ujian</span>
                    <span class="text-xs font-semibold text-slate-800 truncate block">{{ $ujian->judul ?? 'Ujian' }}</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Tanggal Selesai</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $waktuSelesaiFormatted }}</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Jumlah Soal</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $totalSoal }} Soal</span>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Waktu Pengerjaan</span>
                    <span class="text-xs font-semibold text-slate-800 block">{{ $waktuPengerjaan }}</span>
                </div>
            </div>

            <a href="{{ route('peserta.dashboard') }}" class="px-6 py-2.5 bg-brand-primary hover:bg-brand-primary-dark text-white font-semibold text-xs rounded-xl transition cursor-pointer mb-2">
                Kembali ke Beranda
            </a>
        @endif

        <p class="text-[11px] text-slate-400 mt-1">
            Terima kasih telah mengikuti ujian. Silakan perhatikan informasi selanjutnya dari penyelenggara.
        </p>

    </div>
</div>
@endsection
