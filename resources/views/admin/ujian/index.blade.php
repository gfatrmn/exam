@extends('layouts.app')

@section('title', 'Manajemen Ujian — Admin')
@section('header', 'Jadwal & Paket Ujian')

@section('content')
<div x-data="{
        deleteModal: false,
        isDeleting: false,
        deleteTarget: { id: '', judul: '' },

        openDeleteModal(id, judul) {
            this.deleteTarget = { id: id, judul: judul };
            this.deleteModal = true;
        }
     }" class="space-y-6">

    <!-- HEADER CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800 tracking-tight">Jadwal Ujian Seleksi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Atur durasi, jadwal akses, passing grade, dan acak soal untuk sesi ujian.</p>
        </div>

        <a href="{{ route('admin.ujian.create') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition-all flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Ujian Baru
        </a>
    </div>

    <!-- NOTIFIKASI -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-sm">
            <span>{{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 font-bold">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center justify-between shadow-sm">
            <span>{{ session('error') }}</span>
            <button onclick="this.parentElement.remove()" class="text-rose-600 font-bold">&times;</button>
        </div>
    @endif

    <!-- TABEL JADWAL UJIAN -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4 text-center">No</th>
                        <th class="py-3.5 px-4">Judul Ujian & Kategori</th>
                        <th class="py-3.5 px-4 text-center">Durasi / Soal</th>
                        <th class="py-3.5 px-4 text-center">Passing Grade</th>
                        <th class="py-3.5 px-4">Waktu Akses</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ujians as $index => $ujian)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 text-center font-bold text-slate-500">
                                {{ $ujians->firstItem() + $index }}
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $ujian->judul }}</p>
                                <span class="inline-block mt-0.5 text-[10px] font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100">
                                    {{ $ujian->kategori->nama_kategori ?? 'Umum' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="font-bold text-slate-700">{{ $ujian->durasi_menit }} Mnt</span>
                                <span class="text-slate-400">/ {{ $ujian->jumlah_soal }} Soal</span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-emerald-700 whitespace-nowrap">
                                {{ number_format($ujian->passing_grade, 0) }}%
                            </td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-600 whitespace-nowrap">
                                <p><span class="font-bold text-slate-700">Mulai:</span> {{ $ujian->waktu_mulai->format('d M Y, H:i') }}</p>
                                <p><span class="font-bold text-slate-700">Selesai:</span> {{ $ujian->waktu_selesai->format('d M Y, H:i') }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.ujian.toggle-publish', $ujian->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1 rounded-full text-[10px] font-bold border transition-all {{ $ujian->is_published ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                        {{ $ujian->is_published ? '✓ Published' : 'Draft' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.ujian.edit', $ujian->id) }}" class="p-2 rounded-xl bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition-colors" title="Edit Ujian">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <button @click="openDeleteModal('{{ $ujian->id }}', '{{ addslashes($ujian->judul) }}')" type="button" class="p-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors" title="Hapus Ujian">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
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
    </div>

    <!-- MODAL HAPUS -->
    <template x-teleport="body">
        <div x-show="deleteModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-cloak>
            <div @click.outside="deleteModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 text-center space-y-4 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Ujian Ini?</h3>
                <p class="text-xs text-slate-500">Tindakan ini akan menghapus paket ujian <span class="font-bold" x-text="deleteTarget.judul"></span> beserta riwayat attempt peserta.</p>

                <form :action="'{{ url('admin/ujian') }}/' + deleteTarget.id" method="POST" @submit="isDeleting = true" class="flex justify-center gap-2 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold">Batal</button>
                    <button type="submit" :disabled="isDeleting" class="px-5 py-2 rounded-xl bg-rose-600 text-white text-xs font-semibold">Hapus</button>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
