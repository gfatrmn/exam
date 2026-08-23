@extends('layouts.app')

@section('title', 'Buat Ujian Baru — Admin')
@section('header', 'Tambah Jadwal Ujian')

@section('content')
<div x-data="{ isSubmitting: false }" class="max-w-4xl mx-auto space-y-4">

    <!-- NAVIGATION BACK BUTTON -->
    <div>
        <a href="{{ route('admin.ujian.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Daftar Ujian
        </a>
    </div>

    <!-- HEADER CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <!-- Icon Buat Ujian Baru -->
            <svg class="w-7 h-10 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>

            <!-- Text Header -->
            <div class="space-y-0.5">
                <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                    Konfigurasi Ujian Baru
                </h2>
                <p class="text-xs text-slate-500 leading-normal">
                    Tentukan nama sesi, kategori soal, batas waktu akses, dan aturan pengacakan.
                </p>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI ERROR -->
    @if (session('error') || $errors->any())
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium space-y-1 shadow-sm animate-fade-in">
            <div class="flex items-center justify-between font-bold">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') ?? 'Gagal menyimpan konfigurasi ujian. Periksa inputan berikut:' }}</span>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-rose-600 font-bold p-1">&times;</button>
            </div>
            @if ($errors->any())
                <ul class="list-disc list-inside pl-6 text-[11px] text-rose-700 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <!-- FORM TAMBAH UJIAN (DIRAPATKAN SPACING-NYA) -->
    <form method="POST" action="{{ route('admin.ujian.store') }}" @submit="isSubmitting = true" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4 text-xs">
        @csrf

        <!-- INFORMASI UTAMA -->
        <div class="space-y-3">
            <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Detail Sesi Ujian</h4>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Judul Ujian <span class="text-rose-500">*</span></label>
                    <input type="text" name="judul" value="{{ old('judul') }}" placeholder="misal: Seleksi Tahap 1 — Teknisi NOC" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 py-2">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Kategori Soal <span class="text-rose-500">*</span></label>
                    <select name="kategori_soal_id" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 py-2">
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
                <textarea name="deskripsi" rows="2" placeholder="Petunjuk khusus untuk peserta..." class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 py-2">{{ old('deskripsi') }}</textarea>
            </div>
        </div>

        <hr class="border-slate-100">

        <!-- PARAMETER PENILAIAN & DURASI -->
        <div class="space-y-3">
            <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Durasi & Nilai</h4>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Durasi Pengerjaan (Menit) <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="number" min="5" max="360" name="durasi_menit" value="{{ old('durasi_menit', 60) }}" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 pr-12 py-2">
                        <span class="absolute right-3 top-2 text-[11px] font-semibold text-slate-400 pointer-events-none">Menit</span>
                    </div>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Jumlah Soal Diambil <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="number" min="1" name="jumlah_soal" value="{{ old('jumlah_soal', 30) }}" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 pr-12 py-2">
                        <span class="absolute right-3 top-2 text-[11px] font-semibold text-slate-400 pointer-events-none">Soal</span>
                    </div>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Passing Grade (%) <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="number" step="0.01" min="0" max="100" name="passing_grade" value="{{ old('passing_grade', 70) }}" required class="w-full rounded-xl border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 pr-8 py-2">
                        <span class="absolute right-3 top-2 text-[11px] font-semibold text-slate-400 pointer-events-none">%</span>
                    </div>
                </div>
            </div>
        </div>

        <hr class="border-slate-100">

        <!-- JADWAL WAKTU AKSES -->
        <div class="space-y-3">
            <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Jadwal Akses Peserta</h4>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Waktu Mulai Akses <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <input type="datetime-local" name="waktu_mulai" value="{{ old('waktu_mulai') }}" required class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Peserta baru dapat membuka ujian pada tanggal/jam ini.</span>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Waktu Selesai Akses <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <input type="datetime-local" name="waktu_selesai" value="{{ old('waktu_selesai') }}" required class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Batas akhir penyerahan atau akses membuka ujian.</span>
                </div>
            </div>
        </div>

        <!-- PENGATURAN ACAK & ASSIGN -->
        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100 space-y-2.5">
            <span class="font-bold text-slate-800 block text-xs">Pengaturan Acak & Peserta:</span>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200/80 cursor-pointer hover:border-indigo-200 transition-colors">
                    <input type="checkbox" name="is_random_soal" value="1" {{ old('is_random_soal', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-slate-700 text-xs">Acak Urutan Soal</span>
                </label>

                <label class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200/80 cursor-pointer hover:border-indigo-200 transition-colors">
                    <input type="checkbox" name="is_random_opsi" value="1" {{ old('is_random_opsi', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-slate-700 text-xs">Acak Pilihan Jawaban (A-E)</span>
                </label>

                <label class="flex items-center gap-2 p-2 rounded-xl bg-indigo-50/50 border border-indigo-100 cursor-pointer hover:border-indigo-300 transition-colors">
                    <input type="checkbox" name="assign_all" value="1" {{ old('assign_all', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-indigo-800 text-xs">Assign Semua Peserta</span>
                </label>
            </div>
        </div>

        <!-- TOMBOL AKSI UTAMA -->
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('admin.ujian.index') }}" class="px-5 py-2 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors">
                Batal
            </a>
            <button type="submit" :disabled="isSubmitting" class="px-6 py-2 rounded-full bg-brand-primary text-white font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all flex items-center gap-2">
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
