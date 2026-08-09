@extends('layouts.app')

@section('title', 'Hasil & Pemeringkatan Ujian — Admin')
@section('header', 'Laporan Hasil & Pemeringkatan Ujian')

@section('content')
<div x-data="hasilUjianApp()" x-init="init()" class="space-y-6">

    <!-- HEADER CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">

        <!-- BLOK KIRI: IKON TROPHY/RANKING + TEKS JUDUL & DESKRIPSI -->
        <div class="flex items-start gap-3">
            <svg class="w-5 h-5 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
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

        <!-- BLOK KANAN: EXPORT & CETAK LAPORAN -->
        <div class="flex items-center gap-2.5 shrink-0 w-full sm:w-auto justify-end">
            <a :href="'{{ url('admin/hasil/export-excel') }}?ujian_id=' + selectedUjianId"
               class="px-4 py-2.5 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-md shadow-emerald-500/20 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Excel
            </a>
            <a :href="'{{ url('admin/hasil/export-pdf') }}?ujian_id=' + selectedUjianId" target="_blank"
               class="px-4 py-2.5 rounded-full bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 shadow-md shadow-rose-500/20 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak PDF
            </a>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold p-1">&times;</button>
        </div>
    @endif

    <!-- FILTER BAR & STATS RINGKASAN -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
                <!-- Dropdown Pilih Sesi Ujian -->
                <div class="w-full sm:w-72">
                    <label class="font-bold text-slate-700 block mb-1">Pilih Paket Ujian</label>
                    <select x-model="selectedUjianId" @change="filterData()" class="w-full py-2 px-3 rounded-xl border-slate-200 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        @foreach ($ujians as $uj)
                            <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Input Pencarian Peserta -->
                <div class="w-full sm:w-64">
                    <label class="font-bold text-slate-700 block mb-1">Cari Peserta</label>
                    <div class="relative">
                        <input type="text" x-model="searchQuery" @input.debounce.300ms="filterData()" placeholder="Nama / No. Peserta..." class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20">
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Total Statistik Hasil -->
            <div class="flex items-center gap-4 self-end sm:self-auto pt-2 sm:pt-0">
                <div class="text-right">
                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Lulus / Total</span>
                    <span class="text-sm font-black text-emerald-600">{{ $totalLulus ?? 0 }} <span class="text-xs font-normal text-slate-400">/ {{ $totalPeserta ?? 0 }} Peserta</span></span>
                </div>
                <div class="h-8 w-px bg-slate-100"></div>
                <div class="text-right">
                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Rata-Rata Nilai</span>
                    <span class="text-sm font-black text-indigo-600">{{ number_format($rataRataNilai ?? 0, 1) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL HASIL & PEMERINGKATAN (PEMERIKSAAN RANKING) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden text-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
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
                    @forelse ($hasilUjian as $index => $item)
                        @php
                            $rank = $hasilUjian->firstItem() + $index;
                            $isPassed = $item->nilai_akhir >= $item->ujian->passing_grade;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $rank <= 3 ? 'bg-amber-50/20' : '' }}">
                            <!-- Peringkat / Rank Badge -->
                            <td class="py-3.5 px-4 text-center font-bold">
                                @if ($rank == 1)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 text-amber-700 font-black border border-amber-300 shadow-sm" title="Peringkat 1">🥇 1</span>
                                @elseif ($rank == 2)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-slate-700 font-black border border-slate-300 shadow-sm" title="Peringkat 2">🥈 2</span>
                                @elseif ($rank == 3)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-100 text-orange-700 font-black border border-orange-300 shadow-sm" title="Peringkat 3">🥉 3</span>
                                @else
                                    <span class="text-slate-500 font-bold">#{{ $rank }}</span>
                                @endif
                            </td>

                            <!-- Informasi Peserta -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $item->user->name ?? 'Peserta' }}</p>
                                <p class="text-[10px] text-slate-400 font-mono mt-0.5">
                                    {{ $item->user->nomor_peserta ?? '-' }} • {{ $item->user->instansi ?? 'Umum' }}
                                </p>
                            </td>

                            <!-- Breakdown Jawaban (Benar / Salah / Kosong) -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap font-mono text-[11px]">
                                <span class="text-emerald-600 font-bold" title="Benar">{{ $item->jumlah_benar }}B</span> /
                                <span class="text-rose-600 font-bold" title="Salah">{{ $item->jumlah_salah }}S</span> /
                                <span class="text-slate-400 font-bold" title="Kosong">{{ $item->jumlah_kosong }}K</span>
                            </td>

                            <!-- Total Skor Poin -->
                            <td class="py-3.5 px-4 text-center font-bold text-slate-700 whitespace-nowrap">
                                {{ number_format($item->total_skor, 0) }} Pts
                            </td>

                            <!-- Persentase Nilai Akhir -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-black {{ $isPassed ? 'text-indigo-700 bg-indigo-50 border border-indigo-200' : 'text-slate-700 bg-slate-100 border border-slate-200' }}">
                                    {{ number_format($item->nilai_akhir, 1) }}%
                                </span>
                            </td>

                            <!-- Status Passing Grade -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if ($isPassed)
                                    <span class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        ✓ LULUS
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                        ✕ TIDAK LULUS
                                    </span>
                                @endif
                            </td>

                            <!-- Tombol Aksi Detail -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <a href="{{ route('admin.hasil.show', $item->id) }}" class="px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-600 font-bold hover:bg-indigo-100 transition-colors inline-flex items-center gap-1.5" title="Lihat Detail Lembar Jawaban">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Belum ada data hasil ujian untuk sesi yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINASI -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-slate-500 font-medium">
                Menampilkan total <span class="font-bold text-slate-800">{{ $hasilUjian->total() }}</span> peserta
            </div>
            <div>{{ $hasilUjian->links() }}</div>
        </div>
    </div>

</div>

<!-- SCRIPT PENGATURAN FILTER -->
<script>
    function hasilUjianApp() {
        return {
            selectedUjianId: '{{ $selectedUjianId ?? '' }}',
            searchQuery: '{{ request("search") }}',

            init() {
                // Inisialisasi awal
            },

            filterData() {
                let url = new URL(window.location.href);
                if (this.selectedUjianId) url.searchParams.set('ujian_id', this.selectedUjianId);
                if (this.searchQuery) url.searchParams.set('search', this.searchQuery);
                else url.searchParams.delete('search');

                window.location.href = url.toString();
            }
        }
    }
</script>
@endsection
