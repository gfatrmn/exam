@extends('layouts.app')

@section('title', 'Hasil & Pemeringkatan Ujian — Admin')
@section('header', 'Laporan Hasil & Pemeringkatan Ujian')

@section('content')
    <div x-data="hasilUjianRealtime()" x-init="initData()" class="space-y-6">

        <!-- HEADER CARD -->
        <div
            class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">

            <!-- BLOK KIRI: IKON SERAGAM TANPA CARD WRAPPER -->
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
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

            <!-- BLOK KANAN: TOMBOL AKSI UTAMA -->
            <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-end">
                <a :href="'{{ url('admin/hasil/export-excel') }}?ujian_id=' + selectedUjianId"
                    class="px-4 py-2.5 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-md shadow-emerald-500/20 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Export CSV / Excel
                </a>
                <button type="button" onclick="window.print()"
                    class="px-4 py-2.5 rounded-full bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 shadow-md shadow-rose-500/20 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Laporan
                </button>
            </div>
        </div>

        <!-- MAIN SINGLE CARD: MENYATUKAN FILTER & TABEL PESERTA -->
        <div
            class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden text-xs relative min-h-[350px]">
            

            <!-- FILTER HEADER AREA (STATISTIK DI KIRI, FILTER DI KANAN) -->
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-white">
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">

                    <!-- BLOK KIRI: RINGKASAN STATISTIK -->
                    <div class="flex items-center gap-5 w-full lg:w-auto justify-between lg:justify-start">
                        <div class="text-left">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">LULUS /
                                TOTAL</span>
                            <span class="text-base font-black text-emerald-600">
                                <span x-text="stats.total_lulus">0</span>
                                <span class="text-xs font-normal text-slate-400">/ <span
                                        x-text="stats.total_peserta">0</span> Peserta</span>
                            </span>
                        </div>
                        <div class="h-8 w-px bg-slate-200"></div>
                        <div class="text-left">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">RATA-RATA
                                NILAI</span>
                            <span class="text-base font-black text-indigo-600" x-text="stats.rata_rata">0.0</span>
                        </div>
                    </div>

                    <!-- BLOK KANAN: FILTER PAKET UJIAN & SEARCH -->
                    <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto justify-end">

                        <!-- Dropdown Sesi Ujian -->
                        <div class="w-full sm:w-56">
                            <select x-model="selectedUjianId" @change="fetchRealtimeData()"
                                class="w-full py-2 px-3 rounded-xl border-slate-200 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                @foreach ($ujians as $uj)
                                    <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Input Search dengan Icon & Spinner di Dalam Input Kanan -->
                        <div class="w-full sm:w-64 relative">
                            <input type="text" x-model="searchQuery" @input.debounce.300ms="fetchRealtimeData()"
                                placeholder="Cari nama / no. peserta..."
                                class="w-full pl-9 pr-9 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">

                            <!-- Search Icon (Kiri) -->
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>

                            <!-- Spinner Loading Icon (Kanan di dalam Form Search) -->
                            <div x-show="isLoading" x-cloak class="absolute right-3 top-2.5 flex items-center">
                                <svg class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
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
            </div>

            <!-- TABEL DATA PESERTA -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4 text-center w-14">Rank</th>
                            <th class="py-3.5 px-4">Peserta</th>
                            <th class="py-3.5 px-4 text-center">Jawaban (B/S/K)</th>
                            <th class="py-3.5 px-4 text-center">Total Skor</th>
                            <th class="py-3.5 px-4 text-center">Nilai (%)</th>
                            <th class="py-3.5 px-4 text-center">Status Lulus</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="item in items" :key="item.rank">
                            <tr class="hover:bg-slate-50/80 transition-colors" :class="{ 'bg-amber-50/20': item.rank <= 3 }">
                                <!-- Rank Badge -->
                                <td class="py-3.5 px-4 text-center font-bold">
                                    <template x-if="item.rank === 1">
                                        <span
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 text-amber-700 font-black border border-amber-300 shadow-sm"
                                            title="Peringkat 1">🥇 1</span>
                                    </template>
                                    <template x-if="item.rank === 2">
                                        <span
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-slate-700 font-black border border-slate-300 shadow-sm"
                                            title="Peringkat 2">🥈 2</span>
                                    </template>
                                    <template x-if="item.rank === 3">
                                        <span
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-100 text-orange-700 font-black border border-orange-300 shadow-sm"
                                            title="Peringkat 3">🥉 3</span>
                                    </template>
                                    <template x-if="item.rank > 3">
                                        <span class="text-slate-500 font-bold" x-text="'#' + item.rank"></span>
                                    </template>
                                </td>

                                <!-- Info Peserta -->
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-slate-800" x-text="item.nama"></p>
                                    <p class="text-[10px] text-slate-400 font-mono mt-0.5"
                                        x-text="item.nomor + ' • ' + item.instansi"></p>
                                </td>

                                <!-- Jawaban Breakdown -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap font-mono text-[11px]">
                                    <span class="text-emerald-600 font-bold" x-text="item.jumlah_benar + 'B'"></span> /
                                    <span class="text-rose-600 font-bold" x-text="item.jumlah_salah + 'S'"></span> /
                                    <span class="text-slate-400 font-bold" x-text="item.jumlah_kosong + 'K'"></span>
                                </td>

                                <!-- Total Skor -->
                                <td class="py-3.5 px-4 text-center font-bold text-slate-700 whitespace-nowrap"
                                    x-text="item.total_bobot + ' Pts'"></td>

                                <!-- Persentase Nilai -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-black"
                                        :class="item.is_lulus ? 'text-indigo-700 bg-indigo-50 border border-indigo-200' :
                                            'text-slate-700 bg-slate-100 border border-slate-200'"
                                        x-text="item.nilai + '%'"></span>
                                </td>

                                <!-- Status Passing Grade -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <template x-if="item.is_lulus">
                                        <span
                                            class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ✓ LULUS
                                        </span>
                                    </template>
                                    <template x-if="!item.is_lulus">
                                        <span
                                            class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                            ✕ TIDAK LULUS
                                        </span>
                                    </template>
                                </td>

                                <!-- Tombol Detail -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <a :href="item.detail_url"
                                        class="px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-600 font-bold hover:bg-indigo-100 transition-colors inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        </template>

                        <!-- STATE EMPTY -->
                        <template x-if="items.length === 0 && !isLoading">
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    Belum ada data hasil ujian untuk sesi atau kata kunci yang dipilih.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER REALTIME PAGINATION -->
            <div
                class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="text-xs text-slate-500 font-medium">
                    Menampilkan total <span class="font-bold text-slate-800" x-text="stats.total_peserta">0</span> peserta
                </div>
                <div x-html="paginationHtml"></div>
            </div>
        </div>

    </div>

    <!-- ALPINE JS REALTIME ENGINE -->
    <script>
        function hasilUjianRealtime() {
            return {
                selectedUjianId: '{{ $selectedUjianId }}',
                searchQuery: '',
                isLoading: false,
                items: [],
                stats: {
                    total_peserta: 0,
                    total_lulus: 0,
                    rata_rata: '0.0'
                },
                paginationHtml: '',

                initData() {
                    this.fetchRealtimeData();
                },

                async fetchRealtimeData(pageUrl = null) {
                    if (!this.selectedUjianId) return;

                    this.isLoading = true;

                    try {
                        let url = pageUrl ? new URL(pageUrl) : new URL('{{ route('admin.hasil.index') }}', window
                            .location.origin);

                        if (!pageUrl) {
                            url.searchParams.set('ujian_id', this.selectedUjianId);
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
                            this.paginationHtml = res.pagination;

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
