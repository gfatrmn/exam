@extends('layouts.app')

@section('title', 'Bank Soal — Admin Seleksi PKL')
@section('header', 'Kelola Bank Soal Ujian')

@section('content')
    <div x-data="soalIndexPage()" class="space-y-6">

        <!-- CARD HEADER -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <svg class="w-9 h-10 text-brand-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                </svg>

                <div class="space-y-0.5">
                    <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                        Bank Soal Ujian
                    </h2>
                    <p class="text-xs text-slate-500 leading-normal">
                        Kelola pertanyaan, pilihan jawaban, dan kunci jawaban per bidang keahlian.
                    </p>
                </div>
            </div>

            <!-- BUTTON GROUP -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0 w-full lg:w-auto">
                <button @click="aiModal = true"
                        type="button"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-full bg-purple-600 text-white text-xs font-semibold hover:bg-purple-700 shadow-md shadow-purple-500/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Generate AI
                </button>

                <button @click="importModal = true"
                        type="button"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-md shadow-emerald-500/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Import Excel
                </button>

                <a href="{{ route('admin.soal.create') }}"
                   class="w-full sm:w-auto px-4 py-2.5 rounded-full bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 shadow-md shadow-blue-600/20 transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Soal
                </a>
            </div>
        </div>

        <!-- NOTIFIKASI DINAMIS -->
        <div x-show="actionMessage.text" x-cloak class="transition-all">
            <div :class="actionMessage.type === 'success' ? 'bg-emerald-50/90 border-emerald-200 text-emerald-800' : 'bg-rose-50/90 border-rose-200 text-rose-800'"
                 class="p-4 rounded-2xl border text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center gap-2.5">
                    <template x-if="actionMessage.type === 'success'">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </template>
                    <template x-if="actionMessage.type === 'error'">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </template>
                    <span x-text="actionMessage.text"></span>
                </div>
                <button @click="actionMessage.text = ''" class="font-bold p-1 hover:opacity-75 transition-opacity">&times;</button>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold p-1">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800 font-bold p-1">&times;</button>
            </div>
        @endif

        <!-- TABEL DATA SOAL & FILTER -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <h3 class="text-sm font-bold text-slate-800">Daftar Pertanyaan</h3>

                <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
                    <!-- FILTER KATEGORI -->
                    <select x-model="selectedKategoriFilter"
                            @change="fetchData()"
                            class="w-full sm:w-52 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoris as $kat)
                            <option value="{{ $kat->id }}">{{ $kat->nama_kategori }} ({{ $kat->target_peserta }})</option>
                        @endforeach
                    </select>

                    <!-- INPUT SEARCH -->
                    <div class="w-full sm:w-64 relative">
                        <input type="text"
                               x-model="searchQuery"
                               @input.debounce.300ms="fetchData()"
                               placeholder="Cari pertanyaan..."
                               class="w-full pl-9 pr-9 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">

                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>

                        <div class="absolute right-3 top-2.5 flex items-center">
                            <span x-show="isLoading" x-cloak>
                                <svg class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            </span>
                            <button x-show="!isLoading && (searchQuery || selectedKategoriFilter)" type="button" @click="clearFilter()" class="text-slate-400 hover:text-slate-600" x-cloak>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABEL -->
            <div id="tableWrapper" :class="{ 'opacity-50 pointer-events-none transition-opacity duration-200': isLoading }" class="relative">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[750px]">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3.5 px-4 w-12 text-center">No</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Kategori</th>
                                <th class="py-3.5 px-4">Pertanyaan</th>
                                <th class="py-3.5 px-4 text-center whitespace-nowrap">Kunci</th>
                                <th class="py-3.5 px-4 text-center whitespace-nowrap">Bobot</th>
                                <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse ($soals as $index => $soal)
                                @php
                                    $kunciIndex = $soal->pilihanJawabans->search(function($item) {
                                        return $item->is_jawaban_benar;
                                    });
                                    $kunciHuruf = ($kunciIndex !== false) ? chr(65 + $kunciIndex) : '-';
                                    $gambarUrl = $soal->gambar ? asset('storage/' . $soal->gambar) : null;
                                @endphp

                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-4 text-center font-bold text-slate-500">
                                        {{ $soals->firstItem() + $index }}
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ $soal->kategoriSoal->nama_kategori ?? ($soal->kategori->nama_kategori ?? 'Umum') }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-800 max-w-xl">
                                        <!-- HANYA TEKS PERTANYAAN (TANPA THUMBNAIL GAMBAR) -->
                                        <div class="font-semibold leading-relaxed text-slate-900">
                                            {!! nl2br(e($soal->pertanyaan)) !!}
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full font-bold font-mono text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 uppercase" title="Opsi Benar">
                                            {{ $kunciHuruf }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 text-center font-bold text-slate-700 whitespace-nowrap">
                                        {{ $soal->bobot_nilai }}
                                    </td>

                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- TOMBOL IKON LIHAT GAMBAR (TAMPIL JIKA ADA GAMBAR) -->
                                            @if($gambarUrl)
                                                <button type="button"
                                                        data-gambar="{{ $gambarUrl }}"
                                                        @click="openImageModal($el.getAttribute('data-gambar'))"
                                                        class="p-2 rounded-full bg-slate-100 text-slate-600 hover:bg-slate-700 hover:text-white transition-colors cursor-pointer border border-slate-200"
                                                        title="Lihat Gambar Soal">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                </button>
                                            @endif

                                            <a href="{{ route('admin.soal.edit', $soal->id) }}" class="p-2 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-colors" title="Edit Soal">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>

                                            <button @click="openDeleteModal('{{ $soal->id }}')" type="button" class="p-2 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-colors cursor-pointer" title="Hapus Soal">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-slate-400">
                                        <p class="text-xs font-semibold text-slate-600">Belum ada data soal ditemukan.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER TABEL & PAGINASI -->
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="text-slate-500 font-medium text-center sm:text-left text-[11px] sm:text-xs">
                        Menampilkan <span class="font-bold text-slate-800">{{ $soals->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $soals->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $soals->total() }}</span> soal
                    </div>

                    @if ($soals->hasPages())
                        @php
                            $currentPage = $soals->currentPage();
                            $lastPage = $soals->lastPage();
                            $window = 1;
                        @endphp

                        <div class="pagination-wrapper flex items-center justify-center gap-1.5 w-full sm:w-auto">
                            @if ($soals->onFirstPage())
                                <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100/70 cursor-not-allowed select-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </span>
                            @else
                                <a href="{{ $soals->previousPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-brand-primary-light hover:text-brand-primary transition-all shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </a>
                            @endif

                            <div class="flex items-center gap-1">
                                @if ($currentPage > $window + 1)
                                    <a href="{{ $soals->url(1) }}" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-slate-600 hover:bg-brand-primary-light hover:text-brand-primary transition-all">1</a>
                                    @if ($currentPage > $window + 2)
                                        <span class="w-4 h-8 flex items-center justify-center text-xs text-slate-400 font-bold select-none">...</span>
                                    @endif
                                @endif

                                @for ($page = max(1, $currentPage - $window); $page <= min($lastPage, $currentPage + $window); $page++)
                                    @if ($page == $currentPage)
                                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white bg-brand-primary shadow-brand-primary select-none">
                                            {{ $page }}
                                        </span>
                                    @else
                                        <a href="{{ $soals->url($page) }}" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-slate-600 hover:bg-brand-primary-light hover:text-brand-primary transition-all">
                                            {{ $page }}
                                        </a>
                                    @endif
                                @endfor

                                @if ($currentPage < $lastPage - $window)
                                    @if ($currentPage < $lastPage - $window - 1)
                                        <span class="w-4 h-8 flex items-center justify-center text-xs text-slate-400 font-bold select-none">...</span>
                                    @endif
                                    <a href="{{ $soals->url($lastPage) }}" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-slate-600 hover:bg-brand-primary-light hover:text-brand-primary transition-all">{{ $lastPage }}</a>
                                @endif
                            </div>

                            @if ($soals->hasMorePages())
                                <a href="{{ $soals->nextPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-brand-primary-light hover:text-brand-primary transition-all shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @else
                                <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100/70 cursor-not-allowed select-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- MODAL PREVIEW GAMBAR SOAL -->
        <template x-teleport="body">
            <div x-show="imageModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="imageModal = false" class="bg-white rounded-3xl w-full max-w-2xl p-5 space-y-4 shadow-2xl border border-slate-100 my-auto relative">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-full bg-indigo-50 text-indigo-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <h3 class="text-sm font-bold text-slate-800">Lampiran Gambar Soal</h3>
                        </div>
                        <button type="button" @click="imageModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <div class="max-h-[70vh] overflow-auto flex items-center justify-center bg-slate-50/70 rounded-2xl border border-slate-100 p-3">
                        <img :src="previewImageUrl" alt="Gambar Soal" class="max-w-full max-h-[60vh] h-auto object-contain rounded-xl shadow-xs">
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="button" @click="imageModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-xs hover:bg-slate-200 transition-colors cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- MODAL GENERATE AI -->
        <template x-teleport="body">
            <div x-show="aiModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="if(!isGeneratingAi) aiModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl border border-slate-100 my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-full bg-purple-50 text-purple-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-slate-800">Generate Soal via AI</h3>
                        </div>
                        <button type="button" @click="aiModal = false" :disabled="isGeneratingAi" class="text-slate-400 hover:text-slate-600 text-lg font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.soal.generate-ai') }}" @submit="isGeneratingAi = true" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Target Kategori Soal <span class="text-rose-500">*</span></label>
                            <select name="kategori_soal_id" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500">
                                @foreach ($kategoris as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->nama_kategori }} ({{ $kat->target_peserta }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Topik / Materi Ujian <span class="text-rose-500">*</span></label>
                            <input type="text" name="topik" placeholder="misal: Routing OSPF & Troubleshooting Network NOC" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500">
                        </div>

                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Jumlah Soal yang Dihasilkan <span class="text-rose-500">*</span></label>
                            <input type="number" min="1" max="50" name="jumlah" value="10" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Disarankan 10–30 soal per request agar proses AI lebih cepat.</span>
                        </div>

                        <div class="p-3 bg-purple-50/70 rounded-2xl text-purple-900 text-[11px] leading-relaxed border border-purple-100">
                            💡 <strong>AI akan merancang:</strong> Pertanyaan, 5 pilihan jawaban (A-E), kunci jawaban, dan pembahasan secara lengkap dalam satu kali klik.
                        </div>

                        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="aiModal = false" :disabled="isGeneratingAi" class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isGeneratingAi" class="px-5 py-2.5 rounded-full bg-purple-600 text-white font-semibold hover:bg-purple-700 shadow-md shadow-purple-500/20 transition-all flex items-center gap-2 cursor-pointer">
                                <span x-show="!isGeneratingAi">Mulai Generate</span>
                                <span x-show="isGeneratingAi" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Gemini Merancang Soal...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL IMPORT EXCEL -->
        <template x-teleport="body">
            <div x-show="importModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="importModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl border border-slate-100 my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-800">Import Soal dari Excel</h3>
                        <button type="button" @click="importModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold leading-none cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.soal.import') }}" enctype="multipart/form-data" @submit="isImporting = true" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">File Excel / CSV (.xlsx, .csv) <span class="text-rose-500">*</span></label>
                            <input type="file" name="file_excel" accept=".xlsx, .xls, .csv" required class="w-full text-slate-500 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 border border-slate-200 rounded-xl">
                        </div>

                        <div class="p-3 bg-indigo-50/70 rounded-2xl text-indigo-800 text-[11px] leading-relaxed border border-indigo-100 space-y-1">
                            <p class="font-bold">Ketentuan Format Header Excel:</p>
                            <p class="font-mono text-[10px] bg-white p-1.5 rounded-lg border border-indigo-200 text-indigo-900 overflow-x-auto whitespace-nowrap">
                                kode_kategori | pertanyaan | opsi_a | opsi_b | opsi_c | opsi_d | opsi_e | kunci_jawaban | pembahasan | bobot_nilai
                            </p>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="importModal = false" :disabled="isImporting" class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isImporting" class="px-5 py-2.5 rounded-full bg-emerald-600 text-white font-semibold hover:bg-emerald-700 shadow-md shadow-emerald-500/20 transition-all flex items-center gap-2 cursor-pointer">
                                <span x-show="!isImporting">Mulai Import</span>
                                <span x-show="isImporting" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Mengimpor Data...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL HAPUS SOAL -->
        <template x-teleport="body">
            <div x-show="deleteModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="deleteModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 space-y-5 shadow-2xl border border-slate-100 my-auto text-center">
                    <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>

                    <div class="space-y-1">
                        <h3 class="text-base font-bold text-slate-800">Hapus Soal Ini?</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Apakah Anda yakin ingin menghapus soal ini dari bank soal? Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>

                    <div class="flex justify-center gap-2.5 pt-2">
                        <button type="button" @click="deleteModal = false" :disabled="isDeleting" class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors text-xs cursor-pointer">
                            Batal
                        </button>

                        <button type="button" @click="submitDelete()" :disabled="isDeleting" class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 shadow-md shadow-rose-500/20 transition-all text-xs flex items-center gap-2 cursor-pointer">
                            <span x-show="!isDeleting">Ya, Hapus Soal</span>
                            <span x-show="isDeleting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Menghapus...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- SCRIPT ALPINE DATA -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('soalIndexPage', () => ({
                deleteModal: false,
                importModal: false,
                aiModal: false,
                imageModal: false,

                previewImageUrl: '',

                isDeleting: false,
                isImporting: false,
                isGeneratingAi: false,
                isLoading: false,

                actionMessage: { text: '', type: '' },

                searchQuery: @json($search ?? ''),
                selectedKategoriFilter: @json($kategoriId ?? ''),
                deleteTargetId: '',

                openImageModal(url) {
                    if (!url) return;
                    this.previewImageUrl = url;
                    this.imageModal = true;
                },

                async fetchData() {
                    this.isLoading = true;
                    const query = this.searchQuery ? String(this.searchQuery).trim() : '';
                    const kat = this.selectedKategoriFilter ? String(this.selectedKategoriFilter) : '';

                    let baseUrl = @json(route('admin.soal.index'));
                    let params = new URLSearchParams();

                    if (query) params.append('search', query);
                    if (kat) params.append('kategori_id', kat);

                    let targetUrl = baseUrl + (params.toString() ? '?' + params.toString() : '');

                    try {
                        let response = await fetch(targetUrl, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html'
                            }
                        });

                        if (response.ok) {
                            let htmlText = await response.text();
                            let parser = new DOMParser();
                            let doc = parser.parseFromString(htmlText, 'text/html');

                            let newContent = doc.querySelector('#tableWrapper');
                            let currentContent = document.getElementById('tableWrapper');

                            if (newContent && currentContent) {
                                currentContent.innerHTML = newContent.innerHTML;
                            }

                            history.pushState(null, '', targetUrl);
                        }
                    } catch (error) {
                        console.error('Gagal mengambil data:', error);
                    } finally {
                        this.isLoading = false;
                    }
                },

                clearFilter() {
                    this.searchQuery = '';
                    this.selectedKategoriFilter = '';
                    this.fetchData();
                },

                openDeleteModal(id) {
                    this.deleteTargetId = id;
                    this.isDeleting = false;
                    this.deleteModal = true;
                },

                async submitDelete() {
                    if (!this.deleteTargetId) return;
                    this.isDeleting = true;
                    const deleteUrl = @json(url('admin/soal')) + '/' + this.deleteTargetId;

                    try {
                        let response = await fetch(deleteUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'X-Requested-With': 'XMLHttpRequest',
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                _method: 'DELETE'
                            })
                        });

                        if (response.ok) {
                            this.deleteModal = false;
                            window.location.reload();
                        } else {
                            this.actionMessage = {
                                text: 'Gagal menghapus data soal dari server.',
                                type: 'error'
                            };
                        }
                    } catch (error) {
                        console.error('Error delete:', error);
                        this.actionMessage = {
                            text: 'Terjadi kesalahan jaringan saat menghapus data.',
                            type: 'error'
                        };
                    } finally {
                        this.isDeleting = false;
                    }
                }
            }));
        });
    </script>
@endsection
