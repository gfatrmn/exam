@extends('layouts.app')

@section('title', 'Data Peserta — Admin Seleksi PKL')
@section('header', 'Kelola Peserta Seleksi')

@section('content')
    <div x-data="{
            createModal: false,
            editModal: false,
            importModal: false,
            deleteModal: false,
            bulkDeleteModal: false,

            isCreating: false,
            isUpdating: false,
            isImporting: false,
            isDeleting: false,
            isBulkDeleting: false,
            isLoading: false,

            // State Bulk Delete (Dipersistensikan Lintas Halaman/Search)
            selectedIds: [],

            // State Notifikasi Dinamis via AJAX
            actionMessage: { text: '', type: '' },

            searchQuery: '{{ addslashes($search ?? '') }}',

            newPeserta: { nama_lengkap: '', email: '', nomor_telepon: '', asal_instansi: '' },
            selectedPeserta: { id: '', nomor_peserta: '', nama_lengkap: '', email: '', nomor_telepon: '', asal_instansi: '' },
            deleteTarget: { id: '', nama_lengkap: '' },

            // Real-Time Fetching (Search & Pagination via AJAX)
            async fetchData(url = null) {
                this.isLoading = true;
                const query = this.searchQuery.trim();

                let targetUrl;
                if (url) {
                    let parsedUrl = new URL(url, window.location.origin);
                    if (query) parsedUrl.searchParams.set('search', query);
                    else parsedUrl.searchParams.delete('search');
                    targetUrl = parsedUrl.toString();
                } else {
                    let baseUrl = '{{ route("admin.peserta.index") }}';
                    targetUrl = query ? `${baseUrl}?search=${encodeURIComponent(query)}` : baseUrl;
                }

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

                        // selectedIds TIDAK DIRESET DI SINI AGAR DATA TERPILIH TETAP TERPERSISTENSI
                        history.pushState(null, '', targetUrl);
                    }
                } catch (error) {
                    console.error('Gagal mengambil data:', error);
                } finally {
                    this.isLoading = false;
                }
            },

            clearSearch() {
                this.searchQuery = '';
                this.fetchData();
            },

            // Checkbox Bulk Selection Logic (Smart Page-Aware)
            toggleSelectAll(e) {
                const checkboxes = document.querySelectorAll('.row-checkbox');
                const pageIds = Array.from(checkboxes).map(cb => cb.value);

                if (e.target.checked) {
                    // Tambahkan ID halaman saat ini ke selectedIds tanpa duplikasi
                    pageIds.forEach(id => {
                        if (!this.selectedIds.includes(id)) {
                            this.selectedIds.push(id);
                        }
                    });
                } else {
                    // Hapus HANYA ID halaman saat ini dari selectedIds
                    this.selectedIds = this.selectedIds.filter(id => !pageIds.includes(id));
                }
            },

            isAllSelected() {
                const checkboxes = document.querySelectorAll('.row-checkbox');
                if (checkboxes.length === 0) return false;
                const pageIds = Array.from(checkboxes).map(cb => cb.value);
                return pageIds.every(id => this.selectedIds.includes(id));
            },

            openCreateModal() {
                this.newPeserta = { nama_lengkap: '', email: '', nomor_telepon: '', asal_instansi: '' };
                this.isCreating = false;
                this.createModal = true;
            },

            openEditModal(peserta) {
                this.selectedPeserta = {
                    id: peserta.id || '',
                    nomor_peserta: peserta.nomor_peserta || '',
                    nama_lengkap: peserta.nama_lengkap || '',
                    email: peserta.email || '',
                    nomor_telepon: peserta.nomor_telepon || '',
                    asal_instansi: peserta.asal_instansi || ''
                };
                this.isUpdating = false;
                this.editModal = true;
            },

            openImportModal() {
                this.isImporting = false;
                this.importModal = true;
            },

            openDeleteModal(id, nama) {
                this.deleteTarget = { id: id, nama_lengkap: nama };
                this.isDeleting = false;
                this.deleteModal = true;
            },

            openBulkDeleteModal() {
                if (this.selectedIds.length === 0) return;
                this.isBulkDeleting = false;
                this.bulkDeleteModal = true;
            },

            async submitDelete() {
                this.isDeleting = true;
                const deleteUrl = '{{ url("admin/peserta") }}/' + this.deleteTarget.id;
                const namaPeserta = this.deleteTarget.nama_lengkap;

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

                    if (response.ok) {
                        this.deleteModal = false;
                        // Hapus ID dari state terpilih jika ada
                        this.selectedIds = this.selectedIds.filter(id => id !== this.deleteTarget.id);
                        await this.fetchData(window.location.href);

                        this.actionMessage = {
                            text: `Peserta '${namaPeserta}' telah berhasil dihapus.`,
                            type: 'success'
                        };
                    } else {
                        this.actionMessage = {
                            text: 'Gagal menghapus data peserta dari server.',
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
            },

            async submitBulkDelete() {
                if (this.selectedIds.length === 0) return;
                this.isBulkDeleting = true;

                try {
                    let response = await fetch('{{ route("admin.peserta.bulk-delete") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ids: this.selectedIds })
                    });

                    let resData = await response.json();

                    if (response.ok && resData.success) {
                        this.bulkDeleteModal = false;
                        const deletedCount = resData.deleted_count || this.selectedIds.length;
                        this.selectedIds = []; // Bersihkan pilihan setelah sukses
                        await this.fetchData(window.location.href);

                        this.actionMessage = {
                            text: `Berhasil menghapus ${deletedCount} data peserta secara masal.`,
                            type: 'success'
                        };
                    } else {
                        this.actionMessage = {
                            text: resData.message || 'Gagal menghapus data peserta terpilih.',
                            type: 'error'
                        };
                    }
                } catch (error) {
                    console.error('Error bulk delete:', error);
                    this.actionMessage = {
                        text: 'Terjadi kesalahan jaringan saat melakukan hapus masal.',
                        type: 'error'
                    };
                } finally {
                    this.isBulkDeleting = false;
                }
            }
         }"
         class="space-y-6">

        <!-- CARD HEADER -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <svg class="w-9 h-10 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>

                <div class="space-y-0.5">
                    <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                        Data Peserta
                    </h2>
                    <p class="text-xs text-slate-500 leading-normal">
                        Kelola akun peserta, nomor kontak, dan impor data massal.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <button @click="openImportModal()"
                        type="button"
                        class="px-5 py-2.5 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-md shadow-emerald-600/20 active:scale-95 transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Import Excel
                </button>
                <button @click="openCreateModal()"
                        type="button"
                        class="px-5 py-2.5 rounded-full bg-brand-primary text-white text-xs font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary active:scale-95 transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Peserta
                </button>
            </div>
        </div>

        <!-- FLOATING BULK ACTION BAR -->
        <div x-show="selectedIds.length > 0"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             x-cloak
             class="bg-indigo-900 text-white p-3.5 px-5 rounded-2xl shadow-xl flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="bg-indigo-800 text-indigo-200 text-xs font-bold px-3 py-1 rounded-full border border-indigo-700/60" x-text="selectedIds.length + ' Peserta Terpilih'"></span>
                <p class="text-xs text-indigo-100 hidden sm:block font-medium">Data terpilih tersimpan meskipun Anda berpindah halaman atau melakukan pencarian.</p>
            </div>

            <div class="flex items-center gap-2">
                <button @click="openBulkDeleteModal()" type="button" class="px-4 py-2 rounded-full bg-rose-600 text-white font-bold text-xs hover:bg-rose-700 shadow-md transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Hapus Terpilih
                </button>
                <button @click="selectedIds = []" type="button" class="text-xs text-indigo-300 hover:text-white font-semibold px-2 py-1 cursor-pointer">
                    Batal Pilihan
                </button>
            </div>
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

        @if (session('error') || $errors->any())
            <div class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs font-medium space-y-1.5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5 font-bold">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('error') ?? 'Terdapat kesalahan inputan data:' }}</span>
                    </div>
                    <button onclick="this.parentElement.parentElement.remove()" class="text-rose-600 hover:text-rose-800 font-bold p-1">&times;</button>
                </div>
                @if ($errors->any())
                    <ul class="list-disc list-inside pl-7 text-[11px] text-rose-700 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <!-- TABEL DATA PESERTA & PENCARIAN -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <h3 class="text-sm font-bold text-slate-800">Daftar Peserta</h3>

                <div class="w-full sm:w-80 relative">
                    <input type="text"
                           x-model="searchQuery"
                           @input.debounce.300ms="fetchData()"
                           placeholder="Cari nama, nomor, email, telp..."
                           class="w-full pl-9 pr-9 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">

                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>

                    <div class="absolute right-3 top-2.5 flex items-center">
                        <span x-show="isLoading" x-cloak>
                            <svg class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>

                        <button x-show="!isLoading && searchQuery"
                                type="button"
                                @click="clearSearch()"
                                class="text-slate-400 hover:text-slate-600 focus:outline-none" x-cloak>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- CONTAINER WRAPPER UNTUK REPLACE TABEL & PAGINASI -->
            <div id="tableWrapper">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3.5 px-4 w-10 text-center">
                                    <input type="checkbox" @change="toggleSelectAll($event)" :checked="isAllSelected()" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                </th>
                                <th class="py-3.5 px-4">No. Peserta</th>
                                <th class="py-3.5 px-4">Nama Lengkap</th>
                                <th class="py-3.5 px-4">Email</th>
                                <th class="py-3.5 px-4">No. Telepon</th>
                                <th class="py-3.5 px-4">Asal Instansi</th>
                                <th class="py-3.5 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse ($pesertas as $peserta)
                                <tr class="hover:bg-slate-50/80 transition-colors group">
                                    <td class="py-3.5 px-4 text-center">
                                        <input type="checkbox"
                                               value="{{ $peserta->id }}"
                                               x-model="selectedIds"
                                               :checked="selectedIds.includes('{{ $peserta->id }}')"
                                               class="row-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-indigo-600 font-mono whitespace-nowrap">
                                        {{ $peserta->nomor_peserta }}
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">
                                        {{ $peserta->nama_lengkap }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 font-medium">
                                        {{ $peserta->email }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600 font-mono">
                                        {{ $peserta->nomor_telepon ?? '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        {{ $peserta->asal_instansi ?? '—' }}
                                    </td>

                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-2">
                                            <button @click="openEditModal({
                                                        id: '{{ $peserta->id }}',
                                                        nomor_peserta: '{{ $peserta->nomor_peserta }}',
                                                        nama_lengkap: '{{ addslashes($peserta->nama_lengkap) }}',
                                                        email: '{{ $peserta->email }}',
                                                        nomor_telepon: '{{ $peserta->nomor_telepon ?? '' }}',
                                                        asal_instansi: '{{ addslashes($peserta->asal_instansi ?? '') }}'
                                                    })"
                                                    type="button"
                                                    class="p-2 rounded-full bg-brand-primary-light text-brand-primary hover:bg-brand-primary hover:text-white transition-all cursor-pointer"
                                                    title="Edit Data">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>

                                            <button @click="openDeleteModal('{{ $peserta->id }}', '{{ addslashes($peserta->nama_lengkap) }}')"
                                                    type="button"
                                                    class="p-2 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all cursor-pointer"
                                                    title="Hapus Peserta">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-400">
                                        <div class="max-w-xs mx-auto space-y-2">
                                            <svg class="w-8 h-8 text-slate-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            <p class="text-xs font-semibold text-slate-600">Tidak ada data peserta ditemukan.</p>
                                            <p class="text-[11px] text-slate-400">Coba kata kunci lain atau tambahkan data peserta baru.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER TABEL -->
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="text-slate-500 font-medium text-center sm:text-left">
                        Menampilkan <span class="font-bold text-slate-800">{{ $pesertas->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $pesertas->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $pesertas->total() }}</span> peserta
                    </div>

                    @if ($pesertas->hasPages())
                        <div class="pagination-wrapper flex items-center justify-center gap-1.5">
                            @if ($pesertas->onFirstPage())
                                <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100 cursor-not-allowed">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </span>
                            @else
                                <a href="{{ $pesertas->previousPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 hover:text-indigo-600 transition-all shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </a>
                            @endif

                            @foreach ($pesertas->getUrlRange(1, $pesertas->lastPage()) as $page => $url)
                                @if ($page == $pesertas->currentPage())
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white bg-brand-primary shadow-md shadow-brand-primary">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-all">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            @if ($pesertas->hasMorePages())
                                <a href="{{ $pesertas->nextPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 hover:text-indigo-600 transition-all shadow-xs">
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

        <!-- MODAL TAMBAH PESERTA -->
        <template x-teleport="body">
            <div x-show="createModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="createModal = false" class="bg-white rounded-3xl w-full max-w-lg p-6 space-y-5 shadow-2xl border border-slate-100 my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Tambah Peserta Baru</h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">Lengkapi identitas calon peserta seleksi PKL.</p>
                        </div>
                        <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg font-bold leading-none">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.peserta.store') }}" @submit="isCreating = true" class="space-y-4 text-xs">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                                <input type="text" name="nama_lengkap" x-model="newPeserta.nama_lengkap" required placeholder="Ahmad Fauzi" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Email <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" x-model="newPeserta.email" required placeholder="ahmad@example.com" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Nomor Telepon / WA <span class="text-rose-500">*</span></label>
                                <input type="tel" name="nomor_telepon" x-model="newPeserta.nomor_telepon" required placeholder="081234567890" inputmode="tel" pattern="[0-9+-\s]*" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Asal Instansi / Sekolah</label>
                                <input type="text" name="asal_instansi" x-model="newPeserta.asal_instansi" placeholder="SMK Negeri 1 Kediri" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                            <button type="button" @click="createModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isCreating" class="px-5 py-2.5 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all cursor-pointer">
                                <span x-show="!isCreating">Simpan Peserta</span>
                                <span x-show="isCreating" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL EDIT PESERTA -->
        <template x-teleport="body">
            <div x-show="editModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="editModal = false" class="bg-white rounded-3xl w-full max-w-lg p-6 space-y-5 shadow-2xl border border-slate-100 my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Edit Data Peserta</h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">Perbarui profil dan data kontak peserta.</p>
                        </div>
                        <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg font-bold leading-none">&times;</button>
                    </div>

                    <form :action="'{{ url('admin/peserta') }}/' + selectedPeserta.id" method="POST" @submit="isUpdating = true" class="space-y-4 text-xs">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Nomor Peserta</label>
                                <input type="text" name="nomor_peserta" x-model="selectedPeserta.nomor_peserta" readonly class="w-full rounded-xl border-slate-200 bg-slate-50 font-mono font-bold text-indigo-700 text-xs focus:ring-0 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                                <input type="text" name="nama_lengkap" x-model="selectedPeserta.nama_lengkap" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Email <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" x-model="selectedPeserta.email" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1.5">Nomor Telepon / WA <span class="text-rose-500">*</span></label>
                                <input type="tel" name="nomor_telepon" x-model="selectedPeserta.nomor_telepon" required inputmode="tel" pattern="[0-9+-\s]*" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                        </div>

                        <div>
                            <label class="font-bold text-slate-700 block mb-1.5">Asal Instansi</label>
                            <input type="text" name="asal_instansi" x-model="selectedPeserta.asal_instansi" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        </div>

                        <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                            <button type="button" @click="editModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isUpdating" class="px-5 py-2.5 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all cursor-pointer">
                                <span x-show="!isUpdating">Perbarui Data</span>
                                <span x-show="isUpdating" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Memperbarui...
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
                <div @click.outside="importModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-5 shadow-2xl border border-slate-100 my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-800">Import Data Peserta via Excel</h3>
                        <button type="button" @click="importModal = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg font-bold leading-none">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.peserta.import') }}" enctype="multipart/form-data" @submit="isImporting = true" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label class="font-bold text-slate-700 block mb-1.5">Pilih File Excel / CSV (.xlsx, .csv) <span class="text-rose-500">*</span></label>
                            <input type="file" name="file_excel" required accept=".xlsx, .xls, .csv" class="w-full text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-all cursor-pointer border border-slate-200 rounded-2xl">
                        </div>

                        <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                            <button type="button" @click="importModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isImporting" class="px-5 py-2.5 rounded-full bg-emerald-600 text-white font-semibold hover:bg-emerald-700 shadow-md transition-all cursor-pointer">
                                <span x-show="!isImporting">Upload & Process</span>
                                <span x-show="isImporting" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Mengimpor...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL KONFIRMASI HAPUS PESERTA (SINGLE) -->
        <template x-teleport="body">
            <div x-show="deleteModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="deleteModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 space-y-5 shadow-2xl border border-slate-100 my-auto text-center">
                    <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>

                    <div class="space-y-1">
                        <h3 class="text-base font-bold text-slate-800">Hapus Peserta?</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Apakah Anda yakin ingin menghapus peserta <span class="font-bold text-slate-800" x-text="deleteTarget.nama_lengkap"></span>? Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>

                    <div class="flex justify-center gap-2.5 pt-2">
                        <button type="button" @click="deleteModal = false" :disabled="isDeleting" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors text-xs cursor-pointer">
                            Batal
                        </button>

                        <button type="button" @click="submitDelete()" :disabled="isDeleting" class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 shadow-md transition-all text-xs flex items-center gap-2 cursor-pointer">
                            <span x-show="!isDeleting">Ya, Hapus Data</span>
                            <span x-show="isDeleting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Menghapus...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- MODAL KONFIRMASI HAPUS MASAL (BULK) -->
        <template x-teleport="body">
            <div x-show="bulkDeleteModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div @click.outside="bulkDeleteModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 space-y-5 shadow-2xl border border-slate-100 my-auto text-center">
                    <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>

                    <div class="space-y-1">
                        <h3 class="text-base font-bold text-slate-800">Hapus Masal Peserta?</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Apakah Anda yakin ingin menghapus <span class="font-bold text-rose-600" x-text="selectedIds.length"></span> data peserta yang dipilih? Seluruh riwayat ujian terkait akan ikut terhapus.
                        </p>
                    </div>

                    <div class="flex justify-center gap-2.5 pt-2">
                        <button type="button" @click="bulkDeleteModal = false" :disabled="isBulkDeleting" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors text-xs cursor-pointer">
                            Batal
                        </button>

                        <button type="button" @click="submitBulkDelete()" :disabled="isBulkDeleting" class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 shadow-md transition-all text-xs flex items-center gap-2 cursor-pointer">
                            <span x-show="!isBulkDeleting">Ya, Hapus Semua</span>
                            <span x-show="isBulkDeleting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Memproses...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- SCRIPT INTERCEPT PAGINASI AJAX -->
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
