@extends('layouts.app')

@section('title', 'Dashboard Peserta — Portal Seleksi PKL')
@section('header', 'Dashboard Peserta')

@section('content')
<div class="space-y-6" x-data="{ search: '' }">

    <!-- WELCOME CARD / BANNER -->
    <div class="relative overflow-hidden rounded-2xl bg-indigo-900 p-4 sm:p-5 text-white shadow-sm border border-indigo-800">
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-800 text-[10px] font-semibold text-indigo-200 border border-indigo-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        Portal Seleksi Online
                    </span>
                </div>
                <h2 class="text-lg sm:text-xl font-black tracking-tight leading-snug">
                    Selamat Datang, {{ $peserta->nama_lengkap }}!
                </h2>
                <p class="text-[11px] sm:text-xs text-indigo-200 max-w-xl font-normal leading-relaxed">
                    Silakan periksa jadwal ujian seleksi Anda di bawah ini dan perhatikan instruksi sebelum memulai pengerjaan.
                </p>
            </div>
        </div>
    </div>

    <!-- DETAIL INFORMASI PESERTA (CARDS RINGKAS) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-4 0h4"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">No. Peserta</p>
                <p class="text-xs font-black text-indigo-600 font-mono truncate">{{ $peserta->nomor_peserta ?? '-' }}</p>
            </div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m0 0h5m0 0v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Instansi / Sekolah</p>
                <p class="text-xs font-bold text-slate-800 truncate" title="{{ $peserta->asal_instansi ?? '-' }}">{{ $peserta->asal_instansi ?? '-' }}</p>
            </div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status Sesi</p>
                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Terverifikasi
                </span>
            </div>
        </div>
    </div>

    <!-- SEKSI JUDUL & SEARCH -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
        <div>
            <h3 class="text-base font-bold text-slate-800">Daftar Ujian Seleksi</h3>
            <p class="text-xs text-slate-500">Pilih ujian yang ditugaskan kepada Anda di bawah ini.</p>
        </div>

        <div class="relative w-full sm:w-64">
            <input type="text"
                   x-model="search"
                   placeholder="Cari ujian..."
                   class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-sm">
            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
    </div>

    <!-- GRID LAYOUT CARD UJIAN -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">

        @forelse ($ujians as $ujian)
            @php
                $now = now();
                $waktuMulai = \Carbon\Carbon::parse($ujian->waktu_mulai);
                $waktuSelesai = \Carbon\Carbon::parse($ujian->waktu_selesai);

                $isBelumMulai = $now->lessThan($waktuMulai);
                $isSudahSelesai = $now->greaterThan($waktuSelesai);

                $attempt = $ujian->attempts->first();
                $statusAttempt = $attempt->status ?? 'assigned';

                // Nilai Akhir jika ujian sudah di-submit
                $nilaiAkhir = optional($attempt->hasilUjian)->nilai ?? null;
            @endphp

            <div x-show="search === '' || '{{ strtolower(addslashes($ujian->judul)) }}'.includes(search.toLowerCase())"
                 class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden">

                <!-- HEADER & ISI KARTU -->
                <div class="p-5 space-y-4">

                    <!-- BADGE STATUS & IKON POJOK KANAN -->
                    <div class="flex items-center justify-between">
                        @if($statusAttempt === 'submitted')
                            <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider border border-emerald-100">
                                SELESAI
                            </span>
                            <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center">
                                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                        @elseif($statusAttempt === 'in_progress')
                            <span class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold uppercase tracking-wider border border-amber-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                SEDANG DIKERJAKAN
                            </span>
                            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        @elseif($isBelumMulai)
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wider">
                                BELUM DIMULAI
                            </span>
                            <div class="w-6 h-6 rounded-md bg-slate-50 text-slate-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        @elseif($isSudahSelesai)
                            <span class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold uppercase tracking-wider border border-rose-100">
                                EXPIRED
                            </span>
                            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-500 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </div>
                        @else
                            <span class="px-2.5 py-1 rounded-md bg-sky-50 text-sky-700 text-[10px] font-bold uppercase tracking-wider border border-sky-100">
                                TERSEDIA
                            </span>
                            <div class="w-6 h-6 rounded-md bg-sky-50 text-sky-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2h8a2 2 0 012 2v16a2 2 0 01-2 2H8a2 2 0 01-2-2V4a2 2 0 012-2zm0 4h8m-8 4h8m-8 4h4"/></svg>
                            </div>
                        @endif
                    </div>

                    <!-- JUDUL UJIAN & SUB-TEXT KATEGORI -->
                    <div class="space-y-1">
                        <h4 class="text-base font-extrabold text-slate-800 leading-snug">
                            {{ $ujian->judul }}
                        </h4>
                        <p class="text-xs text-slate-400 font-medium leading-relaxed">
                            {{ $ujian->kategori->nama_kategori ?? $ujian->deskripsi ?? 'Seleksi PKL' }}
                        </p>
                    </div>

                    <!-- METADATA SOAL (TAMPILAN RAPI & DENGAN ALIGNMENT PRESISI) -->
                    @if($statusAttempt === 'submitted')
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500">Nilai Akhir</span>
                            <span class="text-2xl font-black font-mono text-indigo-600">
                                {{ $nilaiAkhir !== null ? number_format($nilaiAkhir, 0) : '—' }}
                            </span>
                        </div>
                    @else
                        <div class="space-y-2.5 pt-1">
                            <!-- BARIS 1: JUMLAH SOAL & DURASI (FLEX DENGAN RATIO PAS) -->
                            <div class="flex items-center gap-6 text-xs text-slate-600 font-medium">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/>
                                    </svg>
                                    <span>{{ $ujian->jumlah_soal }} Soal</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>{{ $ujian->durasi_menit }} Menit</span>
                                </div>
                            </div>

                            <!-- BARIS 2: PASSING GRADE -->
                            <div class="flex items-center gap-2 text-xs text-slate-600 font-medium">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Passing Grade: {{ $ujian->passing_grade }}</span>
                            </div>
                        </div>
                    @endif

                </div>

                <!-- FOOTER CARD / TOMBOL AKSI -->
                <div class="p-4 pt-0 bg-white flex justify-end">
                    @if($statusAttempt === 'submitted')
                        <a href="{{ route('peserta.ujian.selesai', $ujian->id) }}"
                           class="px-5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 transition shadow-sm">
                            Lihat Hasil
                        </a>
                    @elseif($statusAttempt === 'in_progress')
                        <a href="{{ route('peserta.ujian.show', $ujian->id) }}"
                           class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md shadow-amber-500/20 transition animate-pulse">
                            Lanjutkan Ujian
                        </a>
                    @elseif($isBelumMulai)
                        <button disabled
                                class="px-5 py-2 rounded-xl bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed">
                            Belum Dimulai
                        </button>
                    @elseif($isSudahSelesai)
                        <span class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 font-bold text-xs border border-rose-100">
                            Waktu Akses Habis
                        </span>
                    @else
                        <a href="{{ route('peserta.ujian.welcome', $ujian->id) }}"
                           class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition">
                            Lihat Ujian
                        </a>
                    @endif
                </div>

            </div>
        @empty
            <!-- EMPTY STATE: HANYA MUNCUL JIKA TIDAK ADA DATA UJIAN SAMA SEKALI -->
            <div class="col-span-full py-6 flex items-center justify-center">
                <div class="max-w-md w-full bg-slate-50/70 rounded-3xl border border-dashed border-slate-200 p-8 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-white shadow-sm border border-slate-200 text-slate-400 flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-sm font-bold text-slate-800">Tidak Ada Ujian Lain</h4>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Jadwal ujian baru akan muncul di sini jika dipublikasikan oleh administrator.
                        </p>
                    </div>
                </div>
            </div>
        @endforelse

    </div>

</div>
@endsection
