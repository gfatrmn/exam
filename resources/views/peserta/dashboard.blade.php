@extends('layouts.app')

@section('title', 'Dashboard Peserta — Portal Seleksi PKL')
@section('header', 'Dashboard Peserta')

@section('content')
<div class="space-y-6" x-data="{ search: '' }">

    <!-- WELCOME CARD / BANNER -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 via-indigo-700 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-indigo-500/10">
        <div class="relative z-10 space-y-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md text-[11px] font-semibold text-indigo-200 border border-white/10">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                Sistem CAT Active
            </span>
            <h2 class="text-2xl sm:text-3xl font-black tracking-tight">
                Selamat Datang, {{ $peserta->nama_lengkap }}!
            </h2>
            <p class="text-xs sm:text-sm text-indigo-100/80 max-w-2xl font-normal leading-relaxed">
                Silakan periksa jadwal ujian seleksi Anda di bawah ini. Pastikan untuk membaca instruksi dengan seksama sebelum memulai ujian.
            </p>
        </div>

        <!-- DEKORASI BACKGROUND -->
        <div class="absolute -right-10 -bottom-10 w-60 h-60 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>
        <div class="absolute right-20 -top-10 w-40 h-40 rounded-full bg-purple-500/20 blur-2xl pointer-events-none"></div>
    </div>

    <!-- DETAIL INFORMASI PESERTA (CARDS) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Card 1: Nomor Peserta -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-4 0h4"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">No. Peserta</p>
                <p class="text-sm font-black text-slate-800 truncate">{{ $peserta->nomor_peserta ?? '-' }}</p>
            </div>
        </div>

        <!-- Card 2: Asal Instansi -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m0 0h5m0 0v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Instansi / Sekolah</p>
                <p class="text-sm font-black text-slate-800 truncate">{{ $peserta->asal_instansi ?? '-' }}</p>
            </div>
        </div>

        <!-- Card 3: Status Akun -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Status Akun</p>
                <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Terverifikasi
                </span>
            </div>
        </div>
    </div>

    <!-- SEKSI DAFTAR UJIAN TERSEDIA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">

        <!-- Header Tabel / Card -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-800">Daftar Ujian Seleksi</h3>
                <p class="text-xs text-slate-500">Pilih ujian yang sedang aktif untuk memulai pengerjaan.</p>
            </div>

            <!-- Search Input -->
            <div class="relative w-full sm:w-64">
                <input type="text"
                       x-model="search"
                       placeholder="Cari judul ujian..."
                       class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        <!-- LIST UJIAN -->
        <div class="divide-y divide-slate-100">
            @forelse ($ujians as $ujian)
                <div class="p-5 sm:p-6 hover:bg-slate-50/80 transition flex flex-col md:flex-row md:items-center justify-between gap-6"
                     x-show="search === '' || '{{ strtolower($ujian->judul ?? $ujian->nama_ujian) }}'.includes(search.toLowerCase())">

                    <div class="space-y-2 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold uppercase tracking-wider">
                                {{ $ujian->kategori->nama_kategori ?? 'Seleksi PKL' }}
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="text-xs text-slate-500 font-medium flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ $ujian->durasi_menit ?? $ujian->durasi }} Menit
                            </span>
                        </div>

                        <h4 class="text-base font-bold text-slate-800 leading-snug">
                            {{ $ujian->judul ?? $ujian->nama_ujian }}
                        </h4>

                        <div class="flex flex-wrap items-center gap-y-1 gap-x-4 text-xs text-slate-500 pt-1">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                Waktu Mulai: {{ $ujian->waktu_mulai ? \Carbon\Carbon::parse($ujian->waktu_mulai)->format('d M Y, H:i') : 'Kapan saja' }}
                            </span>
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                Jumlah Soal: {{ $ujian->soals_count ?? $ujian->soal_count ?? '-' }} Soal
                            </span>
                        </div>
                    </div>

                    <!-- ACTION BUTTON -->
                    <div class="shrink-0 flex items-center gap-3 border-t md:border-t-0 pt-4 md:pt-0 border-slate-100">
                        <a href="{{ route('peserta.ujian.welcome', $ujian->id) }}"
                           class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-500/20 transition flex items-center justify-center gap-2">
                            <span>Masuk Kerjakan</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>

                </div>
            @empty
                <!-- EMPTY STATE -->
                <div class="p-12 text-center space-y-3">
                    <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-700">Belum Ada Ujian Aktif</h4>
                        <p class="text-xs text-slate-400 mt-0.5">Jadwal ujian seleksi Anda belum dipublikasikan oleh administrator.</p>
                    </div>
                </div>
            @endforelse
        </div>

    </div>

</div>
@endsection
