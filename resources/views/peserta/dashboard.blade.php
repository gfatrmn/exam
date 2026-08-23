@extends('layouts.app')

@section('title', 'Dashboard Peserta — Portal Seleksi PKL')
@section('header', 'Dashboard Peserta')

@section('content')
    <div class="space-y-6" x-data="{
        search: '',
        loadingUjianId: null,
        init() {
            window.addEventListener('pageshow', () => {
                this.loadingUjianId = null;
            });
        }
    }">

        <!-- ========================================== -->
        <!-- BANNER HERO WELCOME (DENGAN ILUSTRASI)     -->
        <!-- ========================================== -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-900 via-indigo-950 to-blue-900 p-5 sm:p-7 text-white shadow-md border border-indigo-800/80">

            <div class="relative z-10 max-w-xl space-y-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md text-[10px] font-bold text-indigo-200 border border-white/15">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Portal Seleksi Online
                    </span>
                </div>

                <h2 class="text-xl sm:text-2xl font-black tracking-tight leading-snug">
                    Selamat Datang, {{ e($peserta->nama_lengkap ?? 'Peserta') }}!
                </h2>

                <p class="text-xs sm:text-sm text-indigo-100/90 max-w-lg font-normal leading-relaxed">
                    Silakan periksa jadwal ujian seleksi Anda di bawah ini dan perhatikan instruksi sebelum memulai pengerjaan.
                </p>
            </div>

            <!-- ILUSTRASI UNDRAW VECTOR DI SEBELAH KANAN BANNER -->
            <div class="hidden md:block absolute -right-2 -bottom-6 w-56 lg:w-64 pointer-events-none z-10">
                <img src="{{ asset('images/undraw_online-test_cqv0.png') }}"
                     alt="Portal Seleksi"
                     class="w-full h-auto object-contain drop-shadow-2xl opacity-95">
            </div>

            <!-- DEKORASI ACCENT SOFT GLOW & POLA SVG -->
            <div class="absolute -top-12 -right-12 w-64 h-64 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-12 right-48 w-48 h-48 bg-indigo-500/20 rounded-full blur-2xl pointer-events-none"></div>

            <div class="absolute top-4 right-1/3 w-24 h-24 text-white/5 opacity-40 pointer-events-none">
                <svg class="w-full h-full" fill="currentColor" viewBox="0 0 100 100">
                    <pattern id="hero-dots" x="0" y="0" width="16" height="16" patternUnits="userSpaceOnUse">
                        <circle cx="2" cy="2" r="2"/>
                    </pattern>
                    <rect width="100" height="100" fill="url(#hero-dots)"/>
                </svg>
            </div>
        </div>

        <!-- DETAIL INFORMASI PESERTA CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 v1m-4 0h4" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">No. Peserta</p>
                    <p class="text-xs font-black text-indigo-600 font-mono truncate">{{ e($peserta->nomor_peserta ?? '-') }}</p>
                </div>
            </div>

            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m0 0h5m0 0v-5a1 1 0 011-1h2a1 1 0 011 v5m-4 0h4" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Instansi / Sekolah</p>
                    <p class="text-xs font-bold text-slate-800 truncate" title="{{ e($peserta->asal_instansi ?? '-') }}">
                        {{ e($peserta->asal_instansi ?? '-') }}
                    </p>
                </div>
            </div>

            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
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
                <input type="text" x-model.debounce.200ms="search" placeholder="Cari ujian..."
                    class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-xs">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
        </div>

        <!-- GRID LAYOUT CARD UJIAN -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">

            @forelse ($ujians as $ujian)
                @php
                    $now = now();
                    $waktuMulai = $ujian->waktu_mulai ? \Carbon\Carbon::parse($ujian->waktu_mulai) : null;
                    $waktuSelesai = $ujian->waktu_selesai ? \Carbon\Carbon::parse($ujian->waktu_selesai) : null;

                    $isBelumMulai = $waktuMulai && $now->lessThan($waktuMulai);
                    $isSudahSelesai = $waktuSelesai && $now->greaterThan($waktuSelesai);

                    $attempt = $ujian->attempts->first();
                    $statusAttempt = $attempt->status ?? 'assigned';

                    $isNilaiRilis = (bool) ($ujian->tampilkan_nilai ?? false);
                    $hasilUjian = optional($attempt->hasilUjian);

                    $waktuSubmitRaw = $attempt->submitted_at ?? $hasilUjian->waktu_selesai;
                    if ($waktuSubmitRaw) {
                        $waktuSubmit = \Carbon\Carbon::parse($waktuSubmitRaw);
                        $teksWaktuSubmit = $waktuSubmit->format('H:i, d M Y');
                    } else {
                        $teksWaktuSubmit = 'Selesai';
                    }

                    $searchableText = strtolower($ujian->judul);
                @endphp

                <div x-show="search === '' || '{{ str_replace("'", "\'", $searchableText) }}'.includes(search.toLowerCase())"
                    class="bg-white rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-md transition-all duration-200 flex flex-col justify-between overflow-hidden">

                    <div class="p-6 space-y-5">
                        <!-- HEADER CARD STATUS -->
                        <div class="flex items-center justify-between">
                            @if ($statusAttempt === 'submitted')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-extrabold uppercase tracking-wider border border-emerald-200/60">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    SELESAI
                                </span>
                                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @elseif($statusAttempt === 'in_progress')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-50 text-amber-700 text-[11px] font-extrabold uppercase tracking-wider border border-amber-200/60">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    SEDANG DIKERJAKAN
                                </span>
                                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @elseif($isBelumMulai)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-extrabold uppercase tracking-wider border border-slate-200/60">
                                    BELUM DIMULAI
                                </span>
                                <div class="w-8 h-8 rounded-xl bg-slate-50 text-slate-400 border border-slate-100 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @elseif($isSudahSelesai)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-rose-50 text-rose-700 text-[11px] font-extrabold uppercase tracking-wider border border-rose-200/60">
                                    EXPIRED
                                </span>
                                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-500 border border-rose-100 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-blue-50 text-blue-700 text-[11px] font-extrabold uppercase tracking-wider border border-blue-200/60">
                                    TERSEDIA
                                </span>
                                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                </div>
                            @endif
                        </div>

                        <!-- JUDUL UJIAN -->
                        <div class="space-y-1">
                            <h4 class="text-lg font-extrabold text-slate-900 tracking-tight leading-snug">
                                {{ e($ujian->judul) }}
                            </h4>
                            <p class="text-xs font-semibold text-slate-500">
                                {{ e($ujian->kategori->nama_kategori ?? ($ujian->deskripsi ?? 'Seleksi PKL')) }}
                            </p>
                        </div>

                        <!-- METADATA CARD RINGKAS -->
                        @if ($statusAttempt === 'submitted')
                            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-100 space-y-2.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-500 font-medium">Waktu Pengerjaan</span>
                                    <span class="font-bold text-slate-800">
                                        {{ $teksWaktuSubmit }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-500 font-medium">Pengumuman Nilai</span>
                                    @if ($isNilaiRilis)
                                        <span class="font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md border border-emerald-200">
                                            Siap Dilihat
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200/80">
                                            🔒 Menunggu Rilis
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="pt-2 border-t border-slate-100/80 space-y-2.5">
                                <!-- TEKS KETERANGAN JADWAL MULAI SIMPEL -->
                                @if ($isBelumMulai && $waktuMulai)
                                    <div class="flex items-center justify-between text-xs font-semibold text-amber-700">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>Mulai Ujian</span>
                                        </div>
                                        <span class="font-extrabold text-slate-800">
                                            {{ $waktuMulai->translatedFormat('d M Y, H:i') }} WIB
                                        </span>
                                    </div>
                                @endif

                                <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10" />
                                        </svg>
                                        <span>{{ (int) $ujian->jumlah_soal }} Soal</span>
                                    </div>

                                    <div class="flex items-center gap-2 text-slate-600">
                                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>{{ (int) $ujian->durasi_menit }} Menit</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Passing Grade</span>
                                    </div>

                                    <span class="font-extrabold text-slate-900 bg-slate-100 px-2 py-0.5 rounded-md text-[11px]">
                                        {{ (float) $ujian->passing_grade }} Poin
                                    </span>
                                </div>
                            </div>
                        @endif

                    </div>

                    <!-- FOOTER BUTTONS -->
                    <div class="p-6 pt-0 bg-white">
                        @if ($statusAttempt === 'submitted')
                            @if ($isNilaiRilis)
                                <a href="{{ route('peserta.ujian.selesai', $ujian->id) }}"
                                    @click="loadingUjianId = {{ (int) $ujian->id }}"
                                    :class="loadingUjianId === {{ (int) $ujian->id }} ? 'opacity-80 pointer-events-none' : ''"
                                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-500/20 active:scale-[0.99] transition cursor-pointer">
                                    <span x-show="loadingUjianId === {{ (int) $ujian->id }}" class="flex items-center gap-2" x-cloak>
                                        <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span>Memuat...</span>
                                    </span>
                                    <span x-show="loadingUjianId !== {{ (int) $ujian->id }}">Lihat Hasil</span>
                                </a>
                            @else
                                <button disabled
                                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-slate-100 text-slate-400 font-bold text-xs border border-slate-200/80 cursor-not-allowed">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    <span>Hasil Belum Dirilis</span>
                                </button>
                            @endif
                        @elseif($statusAttempt === 'in_progress')
                            <a href="{{ route('peserta.ujian.show', $ujian->id) }}"
                                @click="loadingUjianId = {{ (int) $ujian->id }}"
                                :class="loadingUjianId === {{ (int) $ujian->id }} ? 'opacity-90 pointer-events-none' : ''"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md shadow-amber-500/20 active:scale-[0.99] transition cursor-pointer">
                                <span x-show="loadingUjianId === {{ (int) $ujian->id }}" class="flex items-center gap-2" x-cloak>
                                    <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Menghubungkan Sesi...</span>
                                </span>
                                <span x-show="loadingUjianId !== {{ (int) $ujian->id }}" class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                                    <span>Lanjutkan Ujian</span>
                                </span>
                            </a>
                        @elseif($isBelumMulai)
                            <button disabled class="w-full inline-flex items-center justify-center px-5 py-3 rounded-2xl bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed border border-slate-200/60">
                                Belum Dimulai
                            </button>
                        @elseif($isSudahSelesai)
                            <button disabled class="w-full inline-flex items-center justify-center px-5 py-3 rounded-2xl bg-rose-50 text-rose-600 font-bold text-xs border border-rose-100/80 cursor-not-allowed">
                                Waktu Akses Habis
                            </button>
                        @else
                            <a href="{{ route('peserta.ujian.welcome', $ujian->id) }}"
                                @click="loadingUjianId = {{ (int) $ujian->id }}"
                                :class="loadingUjianId === {{ (int) $ujian->id }} ? 'opacity-90 pointer-events-none' : ''"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 active:scale-[0.99] transition cursor-pointer">
                                <span x-show="loadingUjianId === {{ (int) $ujian->id }}" class="flex items-center gap-2" x-cloak>
                                    <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Membuka Ujian...</span>
                                </span>
                                <span x-show="loadingUjianId !== {{ (int) $ujian->id }}">Lihat Ujian</span>
                            </a>
                        @endif
                    </div>

                </div>
            @empty
                <div class="col-span-full py-12 flex items-center justify-center">
                    <div class="max-w-md w-full bg-slate-50/70 rounded-3xl border border-dashed border-slate-200 p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-white shadow-xs border border-slate-200 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-bold text-slate-800">Tidak Ada Ujian Tersedia</h4>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                Jadwal ujian baru akan muncul di sini secara otomatis setelah diterbitkan oleh administrator.
                            </p>
                        </div>
                    </div>
                </div>
            @endforelse

        </div>

    </div>
@endsection
