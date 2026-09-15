@extends('layouts.app')

@section('title', 'Dashboard — Admin Seleksi PKL')
@section('header', 'Ringkasan Sistem Seleksi')

@section('content')
<div class="space-y-6">

    <!-- CARD HEADER DASHBOARD & QUICK TOGGLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="p-2.5 rounded-2xl bg-brand-primary-light text-brand-primary shrink-0 mt-0.5">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
            </div>
            <div class="space-y-0.5">
                <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                    Pusat Kontrol & Analitik Seleksi
                </h2>
                <p class="text-xs text-slate-500 leading-normal">
                    Pantau statistik pengerjaan, tingkat kelulusan, dan status ujian peserta secara realtime.
                </p>
            </div>
        </div>

        <!-- GLOBAL SWITCH GERBANG UJIAN -->
        <div class="flex items-center gap-3 bg-slate-50 p-2.5 rounded-2xl border border-slate-200/80 shrink-0">
            <div class="space-y-0.5 text-right pl-2">
                <p class="text-[11px] font-bold text-slate-700">Gerbang Ujian Peserta</p>
                <p class="text-[10px] font-semibold {{ $aksesUjianBuka ? 'text-emerald-600' : 'text-rose-600' }}">
                    @if($aksesUjianBuka)
                        ● Berjalan / Dibuka
                    @elseif(isset($ditutupPada) && $ditutupPada)
                        ○ Freeze ({{ \Carbon\Carbon::createFromTimestamp($ditutupPada)->diffForHumans(null, true) }})
                    @else
                        ○ Diberhentikan / Ditutup
                    @endif
                </p>
            </div>

            <form action="{{ route('admin.dashboard.toggle-ujian') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <button type="submit"
                        :disabled="loading"
                        :class="loading ? 'opacity-75 cursor-not-allowed' : ''"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-xs min-w-[110px] justify-center cursor-pointer {{ $aksesUjianBuka ? 'bg-rose-600 hover:bg-rose-700 text-white shadow-rose-500/20' : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-500/20' }}">

                    <template x-if="loading">
                        <svg class="animate-spin w-3.5 h-3.5 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>

                    <template x-if="!loading">
                        <div class="flex items-center gap-1.5">
                            @if($aksesUjianBuka)
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @else
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endif
                        </div>
                    </template>

                    <span x-text="loading ? 'Memproses...' : '{{ $aksesUjianBuka ? 'Tutup Ujian' : 'Buka Ujian' }}'"></span>
                </button>
            </form>
        </div>
    </div>

    <!-- NOTIFIKASI SUCCESS -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-xs animate-fade-in">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold p-1 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- BARIS 1: 4 KARTU STATISTIK KPI UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- Total Peserta Terdaftar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Peserta</span>
                <div class="p-2 rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <h3 class="text-2xl font-black text-slate-800 tracking-tight">{{ number_format($totalPeserta) }}</h3>
                <span class="text-[10px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full">Terdaftar</span>
            </div>
        </div>

        <!-- Ujian Sesi Selesai -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Ujian Selesai</span>
                <div class="p-2 rounded-xl bg-blue-50 text-blue-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <h3 class="text-2xl font-black text-slate-800 tracking-tight">{{ number_format($statsUjian->total_selesai ?? 0) }}</h3>
                <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">
                    {{ $persenSelesai }}% Sesi Selesai
                </span>
            </div>
        </div>

        <!-- Tingkat Kelulusan -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tingkat Kelulusan</span>
                <div class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <h3 class="text-2xl font-black text-emerald-600 tracking-tight">{{ $tingkatKelulusan }}%</h3>
                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
                    {{ $statsUjian->total_lulus ?? 0 }} Lulus
                </span>
            </div>
        </div>

        <!-- Total Bank Soal -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Bank Soal Aktif</span>
                <div class="p-2 rounded-xl bg-purple-50 text-purple-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <h3 class="text-2xl font-black text-slate-800 tracking-tight">{{ number_format($totalSoal) }}</h3>
                <span class="text-[10px] font-bold text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full">
                    {{ $totalKategori }} Kategori
                </span>
            </div>
        </div>

    </div>

    <!-- BARIS 2: PROGRESS UJIAN REALTIME & SHORTCUT AKSES -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- PROGRESS PENGERJAAN UJIAN -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-5 lg:col-span-2">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Status Pengerjaan Ujian</h3>
                    <p class="text-[11px] text-slate-400 font-medium mt-0.5">Akumulasi total penugasan modul ujian seluruh peserta</p>
                </div>
                <span class="text-[11px] text-slate-400 font-medium">Realtime Aggregation</span>
            </div>

            <div class="space-y-4 text-xs">
                <!-- Belum Mengambil Ujian -->
                <div class="space-y-1.5">
                    <div class="flex justify-between font-semibold">
                        <span class="text-slate-600 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Belum Mengambil Ujian
                        </span>
                        <span class="font-bold text-slate-800">{{ number_format($statsUjian->total_belum ?? 0) }} Sesi Ujian</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-slate-400 h-2.5 rounded-full transition-all duration-500"
                             style="width: {{ $persenBelum }}%"></div>
                    </div>
                </div>

                <!-- Sedang Ujian -->
                <div class="space-y-1.5">
                    <div class="flex justify-between font-semibold">
                        <span class="text-amber-700 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span> Sedang Mengerjakan Ujian
                        </span>
                        <span class="font-bold text-amber-800">{{ number_format($statsUjian->total_mengerjakan ?? 0) }} Sesi Ujian</span>
                    </div>
                    <div class="w-full bg-amber-50 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full transition-all duration-500"
                             style="width: {{ $persenMengerjakan }}%"></div>
                    </div>
                </div>

                <!-- Sudah Selesai -->
                <div class="space-y-1.5">
                    <div class="flex justify-between font-semibold">
                        <span class="text-indigo-700 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span> Selesai Ujian
                        </span>
                        <span class="font-bold text-indigo-800">{{ number_format($statsUjian->total_selesai ?? 0) }} Sesi Ujian</span>
                    </div>
                    <div class="w-full bg-indigo-50 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-indigo-600 h-2.5 rounded-full transition-all duration-500"
                             style="width: {{ $persenSelesai }}%"></div>
                    </div>
                </div>
            </div>

            <!-- RATA-RATA NILAI FOOTER -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Rata-rata Nilai Keseluruhan:</span>
                <span class="font-bold font-mono text-indigo-600 text-sm">
                    {{ number_format($statsUjian->rata_rata_nilai ?? 0, 1) }} / 100.0
                </span>
            </div>
        </div>

        <!-- QUICK ACTION SHORTCUT CONTROL -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">Shortcut Pintas</h3>
            </div>

            <div class="space-y-2.5">
                <!-- SHORTCUT: TAMBAH UJIAN BARU -->
                <a href="{{ Route::has('admin.ujian.create') ? route('admin.ujian.create') : route('admin.ujian.index') }}"
                   class="w-full p-3 rounded-xl bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200/80 text-slate-700 text-xs font-semibold transition-all flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                        Tambah Ujian Baru
                    </span>
                    <span class="text-slate-400 group-hover:translate-x-1 transition-transform">→</span>
                </a>

                <!-- SHORTCUT: IMPORT PESERTA -->
                <a href="{{ route('admin.peserta.index') }}"
                   class="w-full p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200/80 text-slate-700 text-xs font-semibold transition-all flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Import Peserta via Excel
                    </span>
                    <span class="text-slate-400 group-hover:translate-x-1 transition-transform">→</span>
                </a>

                <!-- SHORTCUT: GENERATE SOAL AUTOMATION (AI) -->
                <a href="{{ route('admin.soal.index') }}"
                   class="w-full p-3 rounded-xl bg-slate-50 hover:bg-purple-50 hover:text-purple-700 border border-slate-200/80 text-slate-700 text-xs font-semibold transition-all flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        Generate Soal Otomatis (AI)
                    </span>
                    <span class="text-slate-400 group-hover:translate-x-1 transition-transform">→</span>
                </a>
            </div>
        </div>

    </div>

    <!-- BARIS 3: LEADERBOARD SKOR TERTINGGI & TOP INSTANSI -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- TABEL LEADERBOARD TOP 5 PESERTA -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden lg:col-span-2">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    Top 5 Nilai Ujian Tertinggi
                </h3>
                <a href="{{ route('admin.hasil.index') }}" class="text-xs text-indigo-600 font-semibold hover:underline">Lihat Semua →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">No. Peserta</th>
                            <th class="py-3 px-4">Nama Lengkap</th>
                            <th class="py-3 px-4">Instansi</th>
                            <th class="py-3 px-4 text-center">Nilai</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($topPeserta as $top)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-indigo-600 whitespace-nowrap">
                                    {{ $top->nomor_peserta }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-800">
                                    {{ $top->nama_lengkap }}
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    {{ $top->asal_instansi ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-center font-bold font-mono text-slate-800">
                                    {{ $top->nilai }}
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $top->status === 'lulus' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                        {{ strtoupper(str_replace('_', ' ', $top->status ?? 'LULUS')) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada peserta yang menyelesaikan ujian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TOP 5 INSTANSI / SEKOLAH -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">Top Asal Instansi</h3>
                <span class="text-[10px] font-bold text-slate-400 uppercase">Terbanyak</span>
            </div>

            <div class="space-y-3">
                @forelse($distribusiInstansi as $instansi)
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-slate-700 truncate max-w-[180px]" title="{{ $instansi->asal_instansi }}">
                            {{ $instansi->asal_instansi }}
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 font-mono">
                            {{ $instansi->total }} Peserta
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-center text-slate-400 py-6">Belum ada data instansi.</p>
                @endforelse
            </div>
        </div>

    </div>

</div>
@endsection
