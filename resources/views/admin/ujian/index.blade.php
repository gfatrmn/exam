@extends('layouts.app')

@section('title', 'Manajemen Ujian — Admin')
@section('header', 'Jadwal & Paket Ujian')

@section('content')
<div x-data="{
        deleteModal: false,
        isDeleting: false,
        isLoading: false,

        // State Notifikasi Dinamis via AJAX
        actionMessage: { text: '', type: '' },

        deleteTarget: { id: '', judul: '' },

        // Real-Time Fetching (Pagination via AJAX)
        async fetchData(url = null) {
            this.isLoading = true;
            let targetUrl = url || '{{ route("admin.ujian.index") }}';

            try {
                let response = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (response.ok) {
                    let htmlText = await response.text();
                    let parser = new DOMParser();
                    let doc = parser.parseFromString(htmlText, 'text/html');

                    let newTable = doc.querySelector('#tableWrapper');
                    if (newTable) {
                        document.querySelector('#tableWrapper').innerHTML = newTable.innerHTML;
                    }

                    history.pushState(null, '', targetUrl);
                }
            } catch (error) {
                console.error('Gagal mengambil data:', error);
            } finally {
                this.isLoading = false;
            }
        },

        openDeleteModal(id, judul) {
            this.deleteTarget = { id: id, judul: judul };
            this.deleteModal = true;
        },

        async submitDelete() {
            this.isDeleting = true;
            const deleteUrl = '{{ url("admin/ujian") }}/' + this.deleteTarget.id;
            const judulUjian = this.deleteTarget.judul;

            try {
                let response = await fetch(deleteUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ _method: 'DELETE' })
                });

                let result = await response.json();

                if (response.ok) {
                    this.deleteModal = false;
                    await this.fetchData(window.location.href);

                    this.actionMessage = {
                        text: result.message || `Ujian '${judulUjian}' telah berhasil dihapus.`,
                        type: 'success'
                    };
                } else {
                    this.deleteModal = false;
                    this.actionMessage = {
                        text: result.message || 'Gagal menghapus data ujian dari server.',
                        type: 'error'
                    };
                }
            } catch (error) {
                console.error('Error delete:', error);
                this.deleteModal = false;
                this.actionMessage = {
                    text: 'Terjadi kesalahan jaringan saat menghapus data.',
                    type: 'error'
                };
            } finally {
                this.isDeleting = false;
            }
        }
     }" class="space-y-6">

    <!-- HEADER CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <svg class="w-9 h-10 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>

            <div class="space-y-0.5">
                <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                    Jadwal Ujian Seleksi
                </h2>
                <p class="text-xs text-slate-500 leading-normal">
                    Atur durasi, jadwal akses, passing grade, dan acak soal untuk sesi ujian.
                </p>
            </div>
        </div>

        <a href="{{ route('admin.ujian.create') }}" class="px-5 py-2.5 rounded-full bg-brand-primary text-white text-xs font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary active:scale-95 transition-all flex items-center gap-2 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Ujian Baru
        </a>
    </div>

    <!-- NOTIFIKASI DINAMIS AJAX -->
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

    <!-- TABEL JADWAL UJIAN -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div id="tableWrapper">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4 text-center w-12">No</th>
                            <th class="py-3.5 px-4">Judul Ujian & Kategori</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Durasi / Soal</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Passing Grade</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">Waktu Akses</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Status</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ujians as $index => $ujian)
                            @php
                                // Sesuai PRD Section 7.1: Cek apakah ada peserta yang sedang mengerjakan (status: in_progress)
                                $hasActiveAttempt = $ujian->attempts_in_progress_count > 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4 text-center font-bold text-slate-500">
                                    {{ $ujians->firstItem() + $index }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-slate-800 leading-snug">{{ $ujian->judul }}</p>

                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                        <span class="inline-flex items-center whitespace-nowrap text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-full border border-indigo-100 max-w-full truncate">
                                            {{ $ujian->kategori->nama_kategori ?? 'Umum' }}
                                        </span>

                                        @if($hasActiveAttempt)
                                            <span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 animate-pulse">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Sedang Berlangsung ({{ $ujian->attempts_in_progress_count }})
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="font-bold text-slate-700">{{ $ujian->durasi_menit }} Mnt</span>
                                    <span class="text-slate-400">/ {{ $ujian->jumlah_soal }} Soal</span>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200">
                                        {{ number_format($ujian->passing_grade, 0) }}%
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-[11px] text-slate-600 whitespace-nowrap">
                                    <p><span class="font-bold text-slate-700">Mulai:</span> {{ $ujian->waktu_mulai->format('d M Y, H:i') }}</p>
                                    <p><span class="font-bold text-slate-700">Selesai:</span> {{ $ujian->waktu_selesai->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <form method="POST" action="{{ route('admin.ujian.toggle-publish', $ujian->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                @if($hasActiveAttempt) disabled title="Tidak bisa mengubah status saat ujian berlangsung" @endif
                                                class="px-3 py-1 rounded-full text-[10px] font-bold border transition-all {{ $hasActiveAttempt ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60' : ($ujian->is_published ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 cursor-pointer' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200 cursor-pointer') }}">
                                            {{ $ujian->is_published ? '✓ Published' : 'Draft' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($hasActiveAttempt)
                                            <!-- EDIT DISABLED JIKA UJIAN AKTIF -->
                                            <button type="button" disabled class="p-2 rounded-full bg-slate-100 text-slate-300 border border-slate-200 cursor-not-allowed opacity-60" title="Ujian sedang dikerjakan peserta (Edit Dikunci)">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                            <!-- HAPUS DISABLED JIKA UJIAN AKTIF -->
                                            <button type="button" disabled class="p-2 rounded-full bg-slate-100 text-slate-300 border border-slate-200 cursor-not-allowed opacity-60" title="Ujian sedang dikerjakan peserta (Hapus Dikunci)">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        @else
                                            <a href="{{ route('admin.ujian.edit', $ujian->id) }}" class="p-2 rounded-full bg-brand-primary-light text-brand-primary hover:bg-brand-primary hover:text-white transition-all" title="Edit Ujian">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
                                            <button @click="openDeleteModal('{{ $ujian->id }}', '{{ addslashes($ujian->judul) }}')" type="button" class="p-2 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all cursor-pointer" title="Hapus Ujian">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">Belum ada paket/jadwal ujian yang dikonfigurasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- FOOTER TABEL: PAGINASI CUSTOM -->
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <div class="text-slate-500 font-medium text-center sm:text-left">
                    Menampilkan <span class="font-bold text-slate-800">{{ $ujians->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $ujians->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $ujians->total() }}</span> ujian
                </div>

                @if ($ujians->hasPages())
                    <div class="pagination-wrapper flex items-center justify-center gap-1.5">
                        @if ($ujians->onFirstPage())
                            <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100 cursor-not-allowed">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </span>
                        @else
                            <a href="{{ $ujians->previousPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 hover:text-indigo-600 transition-all shadow-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </a>
                        @endif

                        @foreach ($ujians->getUrlRange(1, $ujians->lastPage()) as $page => $url)
                            @if ($page == $ujians->currentPage())
                                <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white bg-brand-primary shadow-md shadow-brand-primary">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-all">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        @if ($ujians->hasMorePages())
                            <a href="{{ $ujians->nextPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 hover:text-indigo-600 transition-all shadow-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @else
                            <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100 cursor-not-allowed">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- MODAL HAPUS VIA AJAX -->
    <template x-teleport="body">
        <div x-show="deleteModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto" x-cloak>

            <div @click.outside="deleteModal = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="bg-white rounded-3xl w-full max-w-sm p-6 text-center space-y-5 shadow-2xl border border-slate-100 my-auto">

                <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>

                <div class="space-y-1">
                    <h3 class="text-base font-bold text-slate-800">Hapus Ujian Ini?</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Tindakan ini akan menghapus paket ujian <span class="font-bold text-slate-800" x-text="deleteTarget.judul"></span> beserta riwayat attempt peserta.
                    </p>
                </div>

                <div class="flex justify-center gap-2.5 pt-2">
                    <button type="button" @click="deleteModal = false" :disabled="isDeleting" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="submitDelete()" :disabled="isDeleting" class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 shadow-md shadow-rose-600/20 transition-all text-xs flex items-center gap-2 cursor-pointer">
                        <span x-show="!isDeleting">Ya, Hapus Ujian</span>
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

<!-- SCRIPT INTERCEPT PAGINASI AJAX TANPA REFRESH HALAMAN -->
<script>
    document.addEventListener('click', function (e) {
        const link = e.target.closest('.pagination-wrapper a');
        if (link) {
            e.preventDefault();
            const targetUrl = link.getAttribute('href');
            if (!targetUrl || targetUrl === '#') return;

            const alpineComponent = Alpine.$data(document.querySelector('[x-data]'));
            if (alpineComponent && typeof alpineComponent.fetchData === 'function') {
                alpineComponent.fetchData(targetUrl);
            } else {
                window.location.href = targetUrl;
            }
        }
    });
</script>
@endsection
