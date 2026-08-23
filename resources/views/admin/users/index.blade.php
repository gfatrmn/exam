@extends('layouts.app')

@section('title', 'Manajemen User Admin — Portal Seleksi PKL')
@section('header', 'Manajemen User Admin')

@section('content')
<div x-data="{
    createModal: false,
    editModal: false,
    deleteModal: false,

    isCreating: false,
    isUpdating: false,
    isDeleting: false,

    newAdmin: { name: '', email: '', password: '' },
    selectedAdmin: { id: '', name: '', email: '' },
    deleteTarget: { id: '', name: '' },

    openEditModal(user) {
        this.selectedAdmin = { id: user.id, name: user.name, email: user.email };
        this.editModal = true;
    },

    openDeleteModal(id, name) {
        this.deleteTarget = { id: id, name: name };
        this.deleteModal = true;
    }
}" class="space-y-6">

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- HEADER CARD & SEARCH -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Kelola Akun Administrator</h2>
            <p class="text-xs text-slate-500 mt-0.5">Tambah, perbarui, atau kelola hak akses pengguna administrator portal.</p>
        </div>

        <div class="flex items-center gap-3 w-full sm:w-auto">
            <form method="GET" action="{{ route('admin.users.index') }}" class="relative flex-1 sm:w-64">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / email..."
                    class="w-full pl-9 pr-4 py-2 text-xs rounded-full border border-slate-200 text-slate-800 focus:border-brand-primary focus:ring-1 focus:ring-brand-primary transition">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </form>

            <button @click="createModal = true" type="button"
                class="px-5 py-2.5 rounded-full bg-brand-primary text-white text-xs font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary active:scale-95 transition-all flex items-center gap-2 shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Admin
            </button>
        </div>
    </div>

    <!-- TABLE LIST ADMIN -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/50 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-5">Administrator</th>
                        <th class="py-3.5 px-4">Email</th>
                        <th class="py-3.5 px-4 text-center">Status Akun</th>
                        <th class="py-3.5 px-4 text-center">Tanggal Dibuat</th>
                        <th class="py-3.5 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-brand-primary text-white font-black flex items-center justify-center text-sm shadow-xs uppercase">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 flex items-center gap-2">
                                            <span>{{ $user->name }}</span>
                                            @if (Auth::id() === $user->id)
                                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200">Anda (Aktif)</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-400">ID #{{ $user->id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 font-mono text-slate-600">
                                {{ $user->email }}
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Full Access
                                </span>
                            </td>
                            <td class="py-4 px-4 text-center text-slate-500 font-mono text-[11px]">
                                {{ $user->created_at ? $user->created_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="py-4 px-5 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button @click="openEditModal({{ json_encode(['id' => $user->id, 'name' => $user->name, 'email' => $user->email]) }})"
                                        type="button" class="p-2 rounded-full bg-brand-primary-light text-brand-primary hover:bg-brand-primary hover:text-white transition-all cursor-pointer" title="Edit Admin">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    @if (Auth::id() !== $user->id)
                                        <button @click="openDeleteModal('{{ $user->id }}', '{{ addslashes($user->name) }}')"
                                            type="button" class="p-2 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all cursor-pointer" title="Hapus Admin">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">
                                Tidak ada akun administrator ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="text-slate-500 font-medium">
                Menampilkan <span class="font-bold text-slate-800">{{ $users->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $users->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $users->total() }}</span> administrator
            </div>
            <div>{{ $users->links() }}</div>
        </div>
    </div>

    <!-- MODAL TAMBAH ADMIN -->
    <template x-teleport="body">
        <div x-show="createModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div @click.outside="createModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-5 shadow-2xl border border-slate-100 my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Tambah Administrator Baru</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Buat kredensial login baru untuk tim admin.</p>
                    </div>
                    <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg font-bold leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.users.store') }}" @submit="isCreating = true" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700 block">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="newAdmin.name" required placeholder="Administrator Baru" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary">
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700 block">Email Admin <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="newAdmin.email" required placeholder="admin@example.com" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary">
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700 block">Password <span class="text-rose-500">* (Min 8 Karakter)</span></label>
                        <input type="password" name="password" x-model="newAdmin.password" required placeholder="••••••••" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary">
                    </div>

                    <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" @click="createModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                        <button type="submit" :disabled="isCreating" class="px-5 py-2.5 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all cursor-pointer">
                            <span x-show="!isCreating">Simpan Admin</span>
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

    <!-- MODAL EDIT ADMIN -->
    <template x-teleport="body">
        <div x-show="editModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div @click.outside="editModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-5 shadow-2xl border border-slate-100 my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Edit Data Administrator</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Perbarui profil atau ganti password admin.</p>
                    </div>
                    <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg font-bold leading-none">&times;</button>
                </div>

                <form :action="'{{ url('admin/users') }}/' + selectedAdmin.id" method="POST" @submit="isUpdating = true" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700 block">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="selectedAdmin.name" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary">
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700 block">Email Admin <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="selectedAdmin.email" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary">
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700 block">Password Baru <span class="text-slate-400 font-normal">(Kosongkan jika tidak ingin mengubah)</span></label>
                        <input type="password" name="password" placeholder="••••••••" class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary">
                    </div>

                    <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" @click="editModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                        <button type="submit" :disabled="isUpdating" class="px-5 py-2.5 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all cursor-pointer">
                            <span x-show="!isUpdating">Perbarui Admin</span>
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

    <!-- MODAL HAPUS ADMIN -->
    <template x-teleport="body">
        <div x-show="deleteModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div @click.outside="deleteModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 space-y-4 shadow-2xl border border-slate-100 my-auto text-center">
                <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>

                <div class="space-y-1">
                    <h3 class="text-base font-bold text-slate-800">Hapus Akun Admin?</h3>
                    <p class="text-xs text-slate-500">Anda akan menghapus akun administrator <span class="font-bold text-slate-800" x-text="deleteTarget.name"></span> secara permanen.</p>
                </div>

                <form :action="'{{ url('admin/users') }}/' + deleteTarget.id" method="POST" @submit="isDeleting = true">
                    @csrf
                    @method('DELETE')

                    <div class="flex items-center justify-center gap-2 pt-2">
                        <button type="button" @click="deleteModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-xs hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                        <button type="submit" :disabled="isDeleting" class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-500/20 transition-all cursor-pointer">
                            <span x-show="!isDeleting">Hapus Admin</span>
                            <span x-show="isDeleting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Menghapus...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection
