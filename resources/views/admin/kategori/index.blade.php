@extends('layouts.app')

@section('title', 'Kategori Soal — Admin Seleksi PKL')
@section('header', 'Kelola Kategori Soal')

@section('content')
    <div x-data="{
        createModal: false,
        editModal: false,
        deleteModal: false,

        isCreating: false,
        isUpdating: false,
        isDeleting: false,
        isLoading: false,

        searchQuery: '{{ addslashes($search ?? '') }}',

        newKategori: { kode_kategori: '', nama_kategori: '', target_peserta: 'NOC', deskripsi: '' },
        selectedKategori: { id: '', kode_kategori: '', nama_kategori: '', target_peserta: 'NOC', deskripsi: '', is_active: true },
        deleteTarget: { id: '', nama_kategori: '' },

        // Real-Time Fetching (Proses per-huruf secara instan)
        async fetchData(url = null) {
            this.isLoading = true;
            const query = this.searchQuery.trim();
            let targetUrl = url || '{{ route('admin.kategori.index') }}?search=' + encodeURIComponent(query);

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

        clearSearch() {
            this.searchQuery = '';
            this.fetchData();
        },

        openCreateModal() {
            this.newKategori = { kode_kategori: 'KTG-' + Math.floor(100 + Math.random() * 900), nama_kategori: '', target_peserta: 'NOC', deskripsi: '' };
            this.isCreating = false;
            this.createModal = true;
        },

        openEditModal(kategori) {
            this.selectedKategori = {
                id: kategori.id,
                kode_kategori: kategori.kode_kategori,
                nama_kategori: kategori.nama_kategori,
                target_peserta: kategori.target_peserta,
                deskripsi: kategori.deskripsi || '',
                is_active: kategori.is_active ? 1 : 0
            };
            this.isUpdating = false;
            this.editModal = true;
        },

        openDeleteModal(id, nama) {
            this.deleteTarget = { id: id, nama_kategori: nama };
            this.isDeleting = false;
            this.deleteModal = true;
        }
    }" class="space-y-6">

        <!-- CARD HEADER -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">

            <!-- BLOK KIRI: IKON + (JUDUL & DESKRIPSI) -->
            <div class="flex items-start gap-3">
                <svg class="w-8 h-8 sm:w-9 sm:h-10 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>

                <div class="space-y-0.5">
                    <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                        Kategori Soal Ujian
                    </h2>
                    <p class="text-xs text-slate-500 leading-normal">
                        Pengelompokan bank soal untuk ujian NOC, Teknisi, maupun Umum.
                    </p>
                </div>
            </div>

            <!-- BLOK KANAN: TOMBOL AKSI -->
            <div class="shrink-0 w-full sm:w-auto">
                <button @click="openCreateModal()" type="button"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-brand-primary text-white text-xs font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Kategori
                </button>
            </div>
        </div>

        <!-- NOTIFIKASI SYSTEM -->
        @if (session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold p-1 rounded-full hover:bg-emerald-100 transition-colors">&times;</button>
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs font-medium space-y-1.5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5 font-bold">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('error') ?? 'Terdapat kesalahan inputan data:' }}</span>
                    </div>
                    <button onclick="this.parentElement.parentElement.remove()" class="text-rose-600 hover:text-rose-800 font-bold p-1 rounded-full hover:bg-rose-100 transition-colors">&times;</button>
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

        <!-- TABEL DATA KATEGORI -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <h3 class="text-sm font-bold text-slate-800">Daftar Kategori</h3>

                <div class="w-full sm:w-80 relative">
                    <input type="text" x-model="searchQuery" @input.debounce.250ms="fetchData()"
                        placeholder="Cari kode, nama kategori, target..."
                        class="w-full pl-9 pr-9 py-2 rounded-full border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">

                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>

                    <div class="absolute right-3 top-2.5 flex items-center">
                        <span x-show="isLoading" x-cloak>
                            <svg class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                        <button x-show="!isLoading && searchQuery" type="button" @click="clearSearch()"
                            class="text-slate-400 hover:text-slate-600 rounded-full p-0.5 hover:bg-slate-100 transition-colors" x-cloak>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div id="tableWrapper">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[600px]">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3.5 px-4">Kode Kategori</th>
                                <th class="py-3.5 px-4">Nama Kategori</th>
                                <th class="py-3.5 px-4">Target Bidang</th>
                                <th class="py-3.5 px-4">Deskripsi</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse ($kategoris as $kategori)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-4 font-bold text-indigo-600 font-mono whitespace-nowrap">
                                        {{ $kategori->kode_kategori }}
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">
                                        {{ $kategori->nama_kategori }}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($kategori->target_peserta === 'NOC')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">NOC</span>
                                        @elseif ($kategori->target_peserta === 'Teknisi')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Teknisi</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">Umum</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate">
                                        {{ $kategori->deskripsi ?? '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($kategori->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 border border-emerald-200 text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 border border-slate-200 text-slate-500">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Tombol Edit -->
                                            <button @click="openEditModal({{ json_encode($kategori) }})" type="button"
                                                class="w-8 h-8 rounded-full bg-brand-primary-light text-brand-primary hover:bg-brand-primary hover:text-white hover:shadow-md hover:shadow-brand-primary transition-all duration-200 flex items-center justify-center cursor-pointer"
                                                title="Edit Kategori">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>

                                            <!-- Tombol Hapus -->
                                            <button @click="openDeleteModal('{{ $kategori->id }}', '{{ addslashes($kategori->nama_kategori) }}')" type="button"
                                                class="w-8 h-8 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white hover:shadow-md hover:shadow-rose-500/20 transition-all duration-200 flex items-center justify-center cursor-pointer"
                                                title="Hapus Kategori">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-slate-400">
                                        <p class="text-xs font-semibold text-slate-600">Belum ada kategori soal.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER TABEL & RESPONSIVE PAGINATION -->
                <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="text-slate-500 font-medium text-center sm:text-left">
                        Menampilkan <span class="font-bold text-slate-800">{{ $kategoris->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $kategoris->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $kategoris->total() }}</span> Kategori
                    </div>

                    @if ($kategoris->hasPages())
                        <div class="pagination flex items-center justify-center gap-1.5">
                            {{-- Previous Page Link --}}
                            @if ($kategoris->onFirstPage())
                                <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100 cursor-not-allowed select-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </span>
                            @else
                                <a href="{{ $kategoris->previousPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 hover:text-indigo-600 transition-all shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </a>
                            @endif

                            {{-- Numeric Page Elements --}}
                            @foreach ($kategoris->getUrlRange(1, $kategoris->lastPage()) as $page => $url)
                                @if ($page == $kategoris->currentPage())
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white bg-brand-primary shadow-md shadow-brand-primary select-none">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-all">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            {{-- Next Page Link --}}
                            @if ($kategoris->hasMorePages())
                                <a href="{{ $kategoris->nextPageUrl() }}" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 hover:text-indigo-600 transition-all shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @else
                                <span class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 bg-slate-100 cursor-not-allowed select-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MODALS AREA (FULL-WIDTH MOBILE / BOTTOM SHEET PATTERN)                   -->
        <!-- ========================================================================= -->

        <!-- MODAL TAMBAH KATEGORI -->
        <template x-teleport="body">
            <div x-show="createModal" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[9999] flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-sm p-0 sm:p-4 overflow-y-auto"
                x-cloak>

                <div @click.outside="createModal = false" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    class="bg-white rounded-t-3xl sm:rounded-3xl w-full sm:max-w-md p-5 sm:p-6 space-y-4 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">

                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                        <h3 class="text-base font-bold text-slate-800">Tambah Kategori Soal</h3>
                        <button type="button" @click="createModal = false"
                            class="text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-slate-100 transition-colors text-xl font-bold leading-none cursor-pointer shrink-0">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.kategori.store') }}" @submit="isCreating = true" class="space-y-3.5 text-xs">
                        @csrf
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Kode Kategori <span class="text-rose-500">*</span></label>
                            <input type="text" name="kode_kategori" x-model="newKategori.kode_kategori" required
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_kategori" x-model="newKategori.nama_kategori" placeholder="misal: Jaringan Dasar NOC" required
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Target Bidang Peserta <span class="text-rose-500">*</span></label>
                            <select name="target_peserta" x-model="newKategori.target_peserta"
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                <option value="NOC">NOC (Network Operation Center)</option>
                                <option value="Teknisi">Teknisi Lapangan / FO</option>
                                <option value="Umum">Umum (Semua Peserta)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Deskripsi Singkat</label>
                            <textarea name="deskripsi" x-model="newKategori.deskripsi" rows="2"
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"></textarea>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="createModal = false" :disabled="isCreating"
                                class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isCreating"
                                class="px-6 py-2.5 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all flex items-center gap-2 cursor-pointer">
                                <span x-show="!isCreating">Simpan Kategori</span>
                                <span x-show="isCreating" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL EDIT KATEGORI -->
        <template x-teleport="body">
            <div x-show="editModal" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[9999] flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-sm p-0 sm:p-4 overflow-y-auto"
                x-cloak>

                <div @click.outside="editModal = false" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    class="bg-white rounded-t-3xl sm:rounded-3xl w-full sm:max-w-md p-5 sm:p-6 space-y-4 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">

                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                        <h3 class="text-base font-bold text-slate-800">Edit Kategori Soal</h3>
                        <button type="button" @click="editModal = false"
                            class="text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-slate-100 transition-colors text-xl font-bold leading-none cursor-pointer shrink-0">&times;</button>
                    </div>

                    <form :action="'{{ url('admin/kategori') }}/' + selectedKategori.id" method="POST"
                        @submit="isUpdating = true" class="space-y-3.5 text-xs">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Kode Kategori <span class="text-rose-500">*</span></label>
                            <input type="text" name="kode_kategori" x-model="selectedKategori.kode_kategori" required
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_kategori" x-model="selectedKategori.nama_kategori" required
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Target Bidang Peserta <span class="text-rose-500">*</span></label>
                            <select name="target_peserta" x-model="selectedKategori.target_peserta"
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                <option value="NOC">NOC (Network Operation Center)</option>
                                <option value="Teknisi">Teknisi Lapangan / FO</option>
                                <option value="Umum">Umum (Semua Peserta)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Status Kategori</label>
                            <select name="is_active" x-model="selectedKategori.is_active"
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktifkan</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Deskripsi Singkat</label>
                            <textarea name="deskripsi" x-model="selectedKategori.deskripsi" rows="2"
                                class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"></textarea>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" @click="editModal = false" :disabled="isUpdating"
                                class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" :disabled="isUpdating"
                                class="px-6 py-2.5 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all flex items-center gap-2 cursor-pointer">
                                <span x-show="!isUpdating">Perbarui Kategori</span>
                                <span x-show="isUpdating" x-cloak class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Memperbarui...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL HAPUS KATEGORI -->
        <template x-teleport="body">
            <div x-show="deleteModal" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[9999] flex items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-sm p-0 sm:p-4 overflow-y-auto"
                x-cloak>

                <div @click.outside="deleteModal = false" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    class="bg-white rounded-t-3xl sm:rounded-3xl w-full sm:max-w-sm p-6 space-y-5 shadow-2xl border border-slate-100 text-center">

                    <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>

                    <div class="space-y-1">
                        <h3 class="text-base font-bold text-slate-800">Hapus Kategori?</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Apakah Anda yakin ingin menghapus kategori <span class="font-bold text-slate-800" x-text="deleteTarget.nama_kategori"></span>? Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>

                    <form :action="'{{ url('admin/kategori') }}/' + deleteTarget.id" method="POST"
                        @submit="isDeleting = true" class="flex justify-center gap-2.5 pt-2">
                        @csrf
                        @method('DELETE')

                        <button type="button" @click="deleteModal = false" :disabled="isDeleting"
                            class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors text-xs cursor-pointer">
                            Batal
                        </button>

                        <button type="submit" :disabled="isDeleting"
                            class="px-6 py-2.5 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 shadow-md shadow-rose-500/20 transition-all text-xs flex items-center gap-2 cursor-pointer">
                            <span x-show="!isDeleting">Ya, Hapus Data</span>
                            <span x-show="isDeleting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Menghapus...
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </template>

    </div>

    <!-- SCRIPT EVENT LISTENER UNTUK INTERCEPT PAGINASI TANPA REFRESH -->
    <script>
        document.addEventListener('click', function(e) {
            const link = e.target.closest('#tableWrapper .pagination a');
            if (link) {
                e.preventDefault();
                const alpineComponent = Alpine.$data(document.querySelector('[x-data]'));
                if (alpineComponent && typeof alpineComponent.fetchData === 'function') {
                    alpineComponent.fetchData(link.href);
                }
            }
        });
    </script>
@endsection
