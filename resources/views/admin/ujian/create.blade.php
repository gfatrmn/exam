@extends('layouts.app')

@section('title', 'Buat Ujian Baru — Admin')
@section('header', 'Tambah Jadwal Ujian')

@section('content')
<div x-data="{ isSubmitting: false }" class="max-w-4xl mx-auto space-y-6">

    <!-- NAVIGATION HEADER -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.ujian.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Daftar Ujian
        </a>
    </div>

    <!-- NOTIFIKASI ERROR (Tampilan Error Jika Validasi Gagal / Stok Soal Kurang) -->
    @if (session('error') || $errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium space-y-1.5 shadow-sm">
            <div class="flex items-center justify-between font-bold">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') ?? 'Gagal menyimpan konfigurasi ujian. Periksa inputan berikut:' }}</span>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-rose-600 font-bold p-1">&times;</button>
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

    <!-- FORM TAMBAH UJIAN -->
    <form method="POST" action="{{ route('admin.ujian.store') }}" @submit="isSubmitting = true" class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-6 text-xs">
        @csrf

        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-base font-bold text-slate-800">Konfigurasi Ujian Baru</h3>
            <p class="text-xs text-slate-500 mt-0.5">Tentukan nama sesi, kategori soal, batas waktu, dan aturan acak.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Judul Ujian <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" value="{{ old('judul') }}" placeholder="misal: Seleksi Tahap 1 — Teknisi NOC" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1">Kategori Soal <span class="text-rose-500">*</span></label>
                <select name="kategori_soal_id" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">-- Pilih Kategori Bank Soal --</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id }}" {{ old('kategori_soal_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama_kategori }} ({{ $kat->target_peserta }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="font-bold text-slate-700 block mb-1">Deskripsi / Petunjuk Ujian (Opsional)</label>
            <textarea name="deskripsi" rows="3" placeholder="Petunjuk khusus untuk peserta..." class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">{{ old('deskripsi') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Durasi Pengerjaan (Menit) <span class="text-rose-500">*</span></label>
                <input type="number" min="5" max="360" name="durasi_menit" value="{{ old('durasi_menit', 60) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1">Jumlah Soal Diambil <span class="text-rose-500">*</span></label>
                <input type="number" min="1" name="jumlah_soal" value="{{ old('jumlah_soal', 30) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1">Passing Grade (%) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0" max="100" name="passing_grade" value="{{ old('passing_grade', 70) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Waktu Mulai Akses <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="waktu_mulai" value="{{ old('waktu_mulai') }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1">Waktu Selesai Akses <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="waktu_selesai" value="{{ old('waktu_selesai') }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>
        </div>

        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
            <span class="font-bold text-slate-800 block">Pengaturan Acak & Peserta:</span>

            <div class="flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_random_soal" value="1" {{ old('is_random_soal', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-slate-700">Acak Urutan Soal</span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_random_opsi" value="1" {{ old('is_random_opsi', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-slate-700">Acak Pilihan Jawaban (A-E)</span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="assign_all" value="1" {{ old('assign_all', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-indigo-700">Otomatis Assign Seluruh Peserta Aktif</span>
                </label>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.ujian.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors">
                Batal
            </a>
            <button type="submit" :disabled="isSubmitting" class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition-all flex items-center gap-2">
                <span x-show="!isSubmitting">Simpan Ujian</span>
                <span x-show="isSubmitting" x-cloak class="flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    Menyimpan...
                </span>
            </button>
        </div>
    </form>
</div>
@endsection
