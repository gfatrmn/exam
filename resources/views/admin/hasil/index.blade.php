@extends('layouts.app')

@section('title', 'Hasil & Pemeringkatan Ujian — Admin')
@section('header', 'Laporan Hasil & Pemeringkatan Ujian')

@section('content')
    <div x-data="hasilUjianRealtime()" x-init="initData()" class="space-y-4">

        <!-- HEADER CARD WITH ACTION BUTTONS -->
        <div
            class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 no-print">
            <div class="flex items-start gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class="w-8 h-8 sm:w-9 sm:h-10 text-brand-primary shrink-0 mt-0.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                </svg>
                <div class="space-y-0.5">
                    <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                        Hasil & Pemeringkatan Ujian
                    </h2>
                    <p class="text-xs text-slate-500 leading-normal">
                        Rekapitulasi skor akhir, status kelulusan passing grade, serta peringkat peserta seleksi PKL.
                    </p>
                </div>
            </div>

            <!-- ACTION BUTTONS: EXPORT CSV & EXPORT PDF LIBRARY -->
            <div
                class="grid grid-cols-1 sm:grid-cols-2 md:flex md:flex-wrap items-center gap-2 w-full lg:w-auto shrink-0 justify-end pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                <!-- TOGGLE RILIS NILAI -->
                <button @click="toggleRilisNilai()" type="button" :disabled="isToggling"
                    class="sm:col-span-2 md:col-span-1 px-3.5 py-2 rounded-full text-xs font-bold border transition-all flex items-center justify-center gap-2 shadow-xs cursor-pointer disabled:opacity-50"
                    :class="stats.is_published ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100' :
                        'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100'">
                    <span x-show="!isToggling"
                        x-text="stats.is_published ? '👁️ Nilai Rilis ke Peserta' : '🔒 Nilai Terkunci (Draft)'"></span>
                    <span x-show="isToggling" x-cloak class="flex items-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        Memproses...
                    </span>
                </button>

                <!-- EXPORT CSV / EXCEL -->
                <a :href="'{{ route('admin.hasil.export-excel') }}?ujian_id=' + selectedUjianId"
                    class="px-3.5 py-2 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="truncate">Export CSV / Excel</span>
                </a>

                <!-- EXPORT PDF (SERVER-SIDE DOMPDF LIBRARY) -->
                <a :href="'{{ route('admin.hasil.export-pdf') }}?ujian_id=' + selectedUjianId" target="_blank"
                    class="px-3.5 py-2 rounded-full bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="truncate">Export PDF</span>
                </a>
            </div>
        </div>

        <!-- 3 STATISTIC CARD HEADER SEJAJAR -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 no-print">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 shrink-0 flex items-center justify-center border border-emerald-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="space-y-0.5 overflow-hidden">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">LULUS / TOTAL
                        PESERTA</span>
                    <div class="flex items-baseline gap-1.5">
                        <p class="text-2xl font-black text-emerald-600" x-text="stats.total_lulus">0</p>
                        <span class="text-xs font-bold text-slate-400 uppercase">/ <span
                                x-text="stats.total_peserta">0</span> Peserta</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 shrink-0 flex items-center justify-center border border-indigo-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
                <div class="space-y-0.5 overflow-hidden">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">RATA-RATA
                        NILAI KELAS</span>
                    <div class="flex items-baseline gap-1.5">
                        <p class="text-2xl font-black text-indigo-600" x-text="stats.rata_rata">0.0</p>
                        <span class="text-xs font-bold text-slate-400 uppercase">Poin</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 shrink-0 flex items-center justify-center border border-purple-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <div class="space-y-0.5 overflow-hidden">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">TARGET
                        PASSING GRADE</span>
                    <div class="flex items-baseline gap-1.5">
                        <p class="text-2xl font-black text-purple-600" x-text="stats.passing_grade + '%'"></p>
                        <span class="text-xs font-bold text-slate-400 uppercase">Minimal</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- FLOATING BULK ACTION TOOLBAR -->
        <div x-show="selectedIds.length > 0" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2" x-cloak
            class="bg-white rounded-2xl p-3 sm:p-3.5 sm:px-5 shadow-lg border border-indigo-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 no-print">

            <div class="flex items-center justify-between sm:justify-start gap-3 w-full sm:w-auto">
                <span
                    class="bg-indigo-50 text-indigo-700 border border-indigo-200 font-extrabold text-xs px-3 py-1 rounded-full flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                    <span x-text="selectedIds.length + ' Peserta Terpilih'"></span>
                </span>
                <p class="text-xs text-slate-500 font-medium hidden md:block">Pilih status kelulusan untuk peserta
                    tercentang:</p>

                <button @click="selectedIds = []" type="button" :disabled="isSubmittingBulk"
                    class="sm:hidden text-xs font-semibold text-slate-400 hover:text-slate-700 px-2 py-0.5">
                    Batal
                </button>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto justify-end">
                <button @click="bulkUpdateStatus('lulus')" type="button" :disabled="isSubmittingBulk"
                    class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all flex items-center justify-center gap-1.5 shadow-xs cursor-pointer disabled:opacity-50 whitespace-nowrap">
                    <svg x-show="!isSubmittingBulk || activeBulkTarget !== 'lulus'" class="w-4 h-4 shrink-0"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg x-show="isSubmittingBulk && activeBulkTarget === 'lulus'" x-cloak
                        class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    <span x-text="(isSubmittingBulk && activeBulkTarget === 'lulus') ? 'Proses...' : 'Set LULUS'"></span>
                </button>

                <button @click="bulkUpdateStatus('tidak_lulus')" type="button" :disabled="isSubmittingBulk"
                    class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition-all flex items-center justify-center gap-1.5 shadow-xs cursor-pointer disabled:opacity-50 whitespace-nowrap">
                    <svg x-show="!isSubmittingBulk || activeBulkTarget !== 'tidak_lulus'" class="w-4 h-4 shrink-0"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <svg x-show="isSubmittingBulk && activeBulkTarget === 'tidak_lulus'" x-cloak
                        class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    <span
                        x-text="(isSubmittingBulk && activeBulkTarget === 'tidak_lulus') ? 'Proses...' : 'Set TIDAK LULUS'"></span>
                </button>

                <div class="hidden sm:block h-4 w-px bg-slate-200 mx-1"></div>

                <button @click="selectedIds = []" type="button" :disabled="isSubmittingBulk"
                    class="hidden sm:block text-xs font-semibold text-slate-500 hover:text-slate-800 px-2 py-1 transition-colors disabled:opacity-50">
                    Batal
                </button>
            </div>
        </div>

        <!-- TABEL HASIL PESERTA -->
        <div
            class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden text-xs print-table-container">
            <div
                class="p-4 border-b border-slate-100 bg-white flex flex-col sm:flex-row items-center justify-between gap-3 no-print">
                <span class="font-bold text-slate-800 text-sm shrink-0">Daftar Hasil Peserta</span>

                <!-- CONTROL BAR RINGKAS -->
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-end">
                    <div class="w-full sm:w-36">
                        <select x-model="selectedUjianId" @change="fetchRealtimeData()"
                            class="w-full py-1.5 px-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500/20 truncate cursor-pointer">
                            @foreach ($ujians as $uj)
                                <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-32">
                        <select x-model="selectedStatus" @change="fetchRealtimeData()"
                            class="w-full py-1.5 px-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500/20 cursor-pointer">
                            <option value="semua">Semua Status</option>
                            <option value="lulus">✓ Lulus</option>
                            <option value="tidak_lulus">✕ Tidak Lulus</option>
                        </select>
                    </div>

                    <div class="w-full sm:w-40 relative">
                        <input type="text" x-model="searchQuery" @input.debounce.300ms="fetchRealtimeData()"
                            placeholder="Cari nama/no..."
                            class="w-full pl-7 pr-7 py-1.5 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20">
                        <svg x-show="!isLoading"
                            class="w-3.5 h-3.5 text-slate-400 absolute left-2 top-2 pointer-events-none" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <div x-show="isLoading" class="absolute left-2 top-2 flex items-center pointer-events-none">
                            <svg class="animate-spin h-3.5 w-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4 text-center w-10 no-print">
                                <input type="checkbox" @change="toggleSelectAll($event)" :checked="isAllSelected()"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            </th>
                            <th class="py-3.5 px-4 text-center w-16">Rank</th>
                            <th class="py-3.5 px-4">Peserta</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Jawaban (B/S/K)</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Pelanggaran</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Nilai (%)</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Status Lulus</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="item in items" :key="item.id">
                            <tr class="hover:bg-slate-50/80 transition-colors"
                                :class="{ 'bg-amber-50/20': item.rank <= 3 }">
                                <td class="py-3.5 px-4 text-center no-print">
                                    <input type="checkbox" :value="item.id" x-model="selectedIds"
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                </td>

                                <td class="py-3.5 px-4 text-center font-bold whitespace-nowrap">
                                    <template x-if="item.rank === 1">
                                        <span>
                                            <span
                                                class="no-print inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-extrabold text-[11px] border border-amber-300">🥇
                                                #1</span>
                                            <span class="hidden print:inline font-bold">#1</span>
                                        </span>
                                    </template>
                                    <template x-if="item.rank === 2">
                                        <span>
                                            <span
                                                class="no-print inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-slate-100 text-slate-800 font-extrabold text-[11px] border border-slate-300">🥈
                                                #2</span>
                                            <span class="hidden print:inline font-bold">#2</span>
                                        </span>
                                    </template>
                                    <template x-if="item.rank === 3">
                                        <span>
                                            <span
                                                class="no-print inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-orange-100 text-orange-800 font-extrabold text-[11px] border border-orange-300">🥉
                                                #3</span>
                                            <span class="hidden print:inline font-bold">#3</span>
                                        </span>
                                    </template>
                                    <template x-if="item.rank > 3">
                                        <span class="font-bold text-slate-800" x-text="'#' + item.rank"></span>
                                    </template>
                                </td>

                                <!-- NAMA & INSTANSI PESERTA -->
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-slate-800" x-text="item.nama"></p>
                                    <p class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="item.instansi"></p>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap font-mono text-[11px]">
                                    <span class="text-emerald-600 font-bold" x-text="item.jumlah_benar + 'B'"></span> /
                                    <span class="text-rose-600 font-bold" x-text="item.jumlah_salah + 'S'"></span> /
                                    <span class="text-slate-400 font-bold" x-text="item.jumlah_kosong + 'K'"></span>
                                </td>

                                <!-- PELANGGARAN CARD (WEB) VS TEKS BIASA (PRINT) -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <template x-if="item.total_pelanggaran === 0">
                                        <span>
                                            <span
                                                class="no-print inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                ✓ 0x Bersih
                                            </span>
                                            <span class="hidden print:inline">0x</span>
                                        </span>
                                    </template>
                                    <template x-if="item.total_pelanggaran > 0">
                                        <span>
                                            <span
                                                class="no-print inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                                ⚠️ <span x-text="item.total_pelanggaran + 'x'"></span>
                                            </span>
                                            <span class="hidden print:inline"
                                                x-text="item.total_pelanggaran + 'x'"></span>
                                        </span>
                                    </template>
                                </td>

                                <!-- NILAI CARD (WEB) VS TEKS BIASA (PRINT) -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="no-print inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-black"
                                        :class="item.is_lulus ? 'text-indigo-700 bg-indigo-50 border border-indigo-200' :
                                            'text-slate-700 bg-slate-100 border border-slate-200'"
                                        x-text="item.nilai + '%'"></span>
                                    <span class="hidden print:inline font-mono font-bold"
                                        x-text="item.nilai + '%'"></span>
                                </td>

                                <!-- STATUS LULUS BADGE (WEB) VS TEKS BIASA (PRINT) -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <button @click="quickToggleSingleStatus(item)" type="button"
                                        title="Klik untuk mengubah status kelulusan"
                                        class="cursor-pointer transition-transform active:scale-95 no-print">
                                        <template x-if="item.is_lulus">
                                            <span
                                                class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100">✓
                                                LULUS</span>
                                        </template>
                                        <template x-if="!item.is_lulus">
                                            <span
                                                class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100">✕
                                                TIDAK LULUS</span>
                                        </template>
                                    </button>
                                    <span class="hidden print:inline-block font-bold text-[8.5pt]"
                                        x-text="item.is_lulus ? 'LULUS' : 'TIDAK LULUS'"></span>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap no-print">
                                    <button @click="openQuickModal(item)" type="button"
                                        class="px-3 py-1.5 rounded-full bg-brand-primary-light text-brand-primary font-bold hover:bg-brand-primary hover:text-white transition-all inline-flex items-center gap-1.5 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <template x-if="items.length === 0 && !isLoading">
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400">Belum ada data hasil ujian
                                    untuk sesi atau kata kunci yang dipilih.</td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div
                class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 no-print">
                <div class="text-xs text-slate-500 font-medium">
                    Menampilkan total <span class="font-bold text-slate-800" x-text="stats.total_peserta">0</span> peserta
                </div>
                <div x-html="paginationHtml"></div>
            </div>
        </div>

        <!-- QUICK DETAIL MODAL (NO PRINT) -->
        <template x-teleport="body">
            <div x-show="quickModal" x-cloak
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto no-print">
                <div @click.outside="quickModal = false"
                    class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl border border-slate-100 text-xs my-auto">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-800" x-text="selectedItem.nama"></h3>
                            <p class="text-[11px] text-slate-400 font-mono mt-0.5"
                                x-text="selectedItem.nomor + ' • ' + selectedItem.instansi"></p>
                        </div>
                        <button type="button" @click="quickModal = false"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                            <span class="text-[10px] text-slate-400 font-bold uppercase block">Nilai (%)</span>
                            <p class="text-2xl font-black text-brand-primary font-mono" x-text="selectedItem.nilai + '%'">
                            </p>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                            <span class="text-[10px] text-slate-400 font-bold uppercase block">Status</span>
                            <p class="text-xs font-extrabold mt-1.5 uppercase"
                                :class="selectedItem.is_lulus ? 'text-emerald-600' : 'text-rose-600'"
                                x-text="selectedItem.is_lulus ? '✓ LULUS' : '✕ TIDAK LULUS'"></p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-50/60 border border-indigo-100 space-y-2 text-indigo-900">
                        <div class="flex justify-between"><span>Jawaban Benar:</span><span
                                class="font-bold text-emerald-600" x-text="selectedItem.jumlah_benar + ' Soal'"></span>
                        </div>
                        <div class="flex justify-between"><span>Jawaban Salah:</span><span class="font-bold text-rose-600"
                                x-text="selectedItem.jumlah_salah + ' Soal'"></span></div>
                        <div class="flex justify-between"><span>Jawaban Kosong:</span><span
                                class="font-bold text-slate-500" x-text="selectedItem.jumlah_kosong + ' Soal'"></span>
                        </div>

                        <div class="pt-2 border-t border-indigo-100 space-y-1">
                            <span class="font-bold block text-slate-700">Rincian Pelanggaran Ujian:</span>
                            <div class="flex justify-between text-[11px] pl-2"><span>Pindah Tab:</span><span
                                    class="font-bold font-mono text-rose-600"
                                    x-text="(selectedItem.detail_pelanggaran?.tab_switch || 0) + 'x'"></span></div>
                            <div class="flex justify-between text-[11px] pl-2"><span>Keluar Fullscreen:</span><span
                                    class="font-bold font-mono text-rose-600"
                                    x-text="(selectedItem.detail_pelanggaran?.exit_fullscreen || 0) + 'x'"></span></div>
                            <div class="flex justify-between text-[11px] pl-2"><span>Fokus Jendela Hilang:</span><span
                                    class="font-bold font-mono text-rose-600"
                                    x-text="(selectedItem.detail_pelanggaran?.window_blur || 0) + 'x'"></span></div>
                        </div>

                        <div class="flex justify-between pt-1 border-t border-indigo-100">
                            <span>Durasi Pengerjaan:</span>
                            <span class="font-bold font-mono text-indigo-950" x-text="selectedItem.durasi"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <a :href="selectedItem.detail_url"
                            class="px-4 py-2 rounded-full bg-brand-primary text-white font-bold text-xs hover:bg-brand-primary-dark transition-all">Lembar
                            Evaluasi Soal →</a>
                        <button type="button" @click="quickModal = false"
                            class="px-4 py-2 rounded-full bg-slate-100 text-slate-600 font-semibold">Tutup</button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function hasilUjianRealtime() {
            return {
                selectedUjianId: '{{ $selectedUjianId }}',
                selectedStatus: 'semua',
                searchQuery: '',
                isLoading: false,
                isToggling: false,
                isSubmittingBulk: false,
                activeBulkTarget: '',
                items: [],
                selectedIds: [],
                ujiansList: @json($ujians),
                stats: {
                    total_peserta: 0,
                    total_lulus: 0,
                    rata_rata: '0.0',
                    passing_grade: 70,
                    is_published: false
                },
                paginationHtml: '',
                quickModal: false,
                selectedItem: {},

                initData() {
                    this.fetchRealtimeData();
                },

                getCurrentUjianJudul() {
                    let found = this.ujiansList.find(u => u.id == this.selectedUjianId);
                    return found ? found.judul : 'Sesi Ujian';
                },

                async fetchRealtimeData(pageUrl = null) {
                    if (!this.selectedUjianId) return;

                    this.isLoading = true;

                    try {
                        let url = pageUrl ? new URL(pageUrl) : new URL('{{ route('admin.hasil.index') }}', window
                            .location.origin);

                        if (!pageUrl) {
                            url.searchParams.set('ujian_id', this.selectedUjianId);
                            url.searchParams.set('status', this.selectedStatus);
                            if (this.searchQuery) {
                                url.searchParams.set('search', this.searchQuery);
                            }
                        }

                        let response = await fetch(url.toString(), {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (response.ok) {
                            let res = await response.json();
                            this.items = res.data;
                            this.stats.total_peserta = res.total_peserta;
                            this.stats.total_lulus = res.total_lulus;
                            this.stats.rata_rata = res.rata_rata;
                            this.stats.passing_grade = res.passing_grade;
                            this.stats.is_published = res.is_published;
                            this.paginationHtml = res.pagination;

                            this.selectedIds = [];

                            this.$nextTick(() => {
                                this.bindPaginationLinks();
                            });
                        }
                    } catch (error) {
                        console.error('Fetch error:', error);
                    } finally {
                        this.isLoading = false;
                    }
                },

                toggleSelectAll(e) {
                    if (e.target.checked) {
                        this.selectedIds = this.items.map(item => item.id);
                    } else {
                        this.selectedIds = [];
                    }
                },

                isAllSelected() {
                    return this.items.length > 0 && this.selectedIds.length === this.items.length;
                },

                async quickToggleSingleStatus(item) {
                    let targetStatus = item.is_lulus ? 'tidak_lulus' : 'lulus';
                    this.selectedIds = [item.id];
                    await this.bulkUpdateStatus(targetStatus);
                },

                async bulkUpdateStatus(targetStatus) {
                    if (this.selectedIds.length === 0 || this.isSubmittingBulk) return;

                    this.isSubmittingBulk = true;
                    this.activeBulkTarget = targetStatus;

                    let isTargetLulus = targetStatus === 'lulus';
                    this.items.forEach(item => {
                        if (this.selectedIds.includes(item.id)) {
                            item.is_lulus = isTargetLulus;
                            item.status = targetStatus;
                        }
                    });

                    try {
                        let token = document.querySelector('meta[name="csrf-token"]')?.content;
                        let response = await fetch('{{ route('admin.hasil.bulk-update-status') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                ids: this.selectedIds,
                                status: targetStatus
                            })
                        });

                        if (response.ok) {
                            let res = await response.json();
                            if (res.success) {
                                await this.fetchRealtimeData();
                            }
                        } else {
                            let errJson = await response.json();
                            alert('Gagal: ' + (errJson.message || 'Status ' + response.status));
                            await this.fetchRealtimeData();
                        }
                    } catch (e) {
                        console.error('Bulk update error:', e);
                        alert('Terjadi kesalahan jaringan.');
                        await this.fetchRealtimeData();
                    } finally {
                        this.isSubmittingBulk = false;
                        this.activeBulkTarget = '';
                    }
                },

                async toggleRilisNilai() {
                    if (!this.selectedUjianId || this.isToggling) return;

                    this.isToggling = true;

                    try {
                        let token = document.querySelector('meta[name="csrf-token"]')?.content;
                        let toggleUrl = `{{ url('admin/hasil/ujian') }}/${this.selectedUjianId}/toggle-tampilkan-nilai`;

                        let response = await fetch(toggleUrl, {
                            method: 'PATCH',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });

                        if (response.ok) {
                            let res = await response.json();
                            if (res.success) {
                                this.stats.is_published = res.tampilkan_nilai;
                            }
                        } else {
                            let errJson = await response.json();
                            alert('Gagal: ' + (errJson.message || 'Status ' + response.status));
                        }
                    } catch (e) {
                        console.error('Toggle error:', e);
                        alert('Terjadi kesalahan jaringan saat merilis nilai.');
                    } finally {
                        this.isToggling = false;
                    }
                },

                openQuickModal(item) {
                    this.selectedItem = item;
                    this.quickModal = true;
                },

                bindPaginationLinks() {
                    const links = document.querySelectorAll('.bg-white nav a, .bg-slate-50 nav a');
                    links.forEach(link => {
                        link.addEventListener('click', (e) => {
                            e.preventDefault();
                            this.fetchRealtimeData(link.getAttribute('href'));
                        });
                    });
                }
            }
        }
    </script>
@endsection
