@extends('layouts.app')

@section('title', 'Tambah Soal Baru — Admin')
@section('header', 'Tambah Soal Baru')

@section('content')
<div x-data="{ isSubmitting: false }" class="max-w-4xl mx-auto space-y-6">

    <!-- NAVIGATION HEADER -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.soal.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Bank Soal
        </a>
    </div>

    <!-- CARD HEADER FORMULIR -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex items-center gap-3.5">
        <div class="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
        </div>
        <div class="space-y-0.5">
            <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                Formulir Butir Soal Ujian
            </h2>
            <p class="text-xs text-slate-500 leading-normal">
                Lengkapi kategori, pertanyaan, pilihan jawaban (A-E), dan kunci jawaban di bawah ini.
            </p>
        </div>
    </div>

    <!-- NOTIFIKASI ERROR -->
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <p class="font-bold">Gagal menyimpan data:</p>
            <ul class="list-disc list-inside pl-2 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- FORM TAMBAH SOAL -->
    <form method="POST" action="{{ route('admin.soal.store') }}" enctype="multipart/form-data" @submit="isSubmitting = true" class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="font-bold text-slate-700 block mb-1 text-xs">Kategori Soal <span class="text-rose-500">*</span></label>
                <select name="kategori_soal_id" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id }}" {{ old('kategori_soal_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama_kategori }} ({{ $kat->target_peserta }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1 text-xs">Bobot Nilai Soal <span class="text-rose-500">*</span></label>
                <input type="number" min="1" name="bobot_nilai" value="{{ old('bobot_nilai', 1) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>
        </div>

        <div>
            <label class="font-bold text-slate-700 block mb-1 text-xs">Teks Pertanyaan <span class="text-rose-500">*</span></label>
            <textarea name="pertanyaan" rows="4" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Tuliskan butir soal secara rinci...">{{ old('pertanyaan') }}</textarea>
        </div>

        <div>
            <label class="font-bold text-slate-700 block mb-1 text-xs">Gambar Pendukung / Topologi (Opsional)</label>
            <input type="file" name="gambar" accept="image/*" class="w-full text-slate-500 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 border border-slate-200 rounded-xl">
        </div>

        <!-- PILIHAN JAWABAN (OPSI A-E) -->
        <div class="space-y-4 pt-2">
            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider text-indigo-600">Pilihan Jawaban (Opsi A - E)</h4>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi A <span class="text-rose-500">*</span></label>
                    <input type="text" name="pilihan[0]" value="{{ old('pilihan.0', old('opsi_a')) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Teks pilihan A">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi B <span class="text-rose-500">*</span></label>
                    <input type="text" name="pilihan[1]" value="{{ old('pilihan.1', old('opsi_b')) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Teks pilihan B">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi C <span class="text-rose-500">*</span></label>
                    <input type="text" name="pilihan[2]" value="{{ old('pilihan.2', old('opsi_c')) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Teks pilihan C">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi D <span class="text-rose-500">*</span></label>
                    <input type="text" name="pilihan[3]" value="{{ old('pilihan.3', old('opsi_d')) }}" required class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Teks pilihan D">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi E (Opsional)</label>
                    <input type="text" name="pilihan[4]" value="{{ old('pilihan.4', old('opsi_e')) }}" class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Teks pilihan E (Kosongkan jika hanya A-D)">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Kunci Jawaban Benar <span class="text-rose-500">*</span></label>
                    <select name="kunci_jawaban" required class="w-full rounded-xl border-slate-200 text-xs font-bold text-emerald-700 uppercase focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                        <option value="0" {{ old('kunci_jawaban') === '0' || old('kunci_jawaban') === 'a' ? 'selected' : '' }}>Opsi A</option>
                        <option value="1" {{ old('kunci_jawaban') === '1' || old('kunci_jawaban') === 'b' ? 'selected' : '' }}>Opsi B</option>
                        <option value="2" {{ old('kunci_jawaban') === '2' || old('kunci_jawaban') === 'c' ? 'selected' : '' }}>Opsi C</option>
                        <option value="3" {{ old('kunci_jawaban') === '3' || old('kunci_jawaban') === 'd' ? 'selected' : '' }}>Opsi D</option>
                        <option value="4" {{ old('kunci_jawaban') === '4' || old('kunci_jawaban') === 'e' ? 'selected' : '' }}>Opsi E</option>
                    </select>
                </div>
            </div>
        </div>

        <div>
            <label class="font-bold text-slate-700 block mb-1 text-xs">Pembahasan Soal (Opsional)</label>
            <textarea name="pembahasan" rows="3" class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Penjelasan analisis jawaban benar...">{{ old('pembahasan') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.soal.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200 transition-colors">
                Batal
            </a>
            <button type="submit" :disabled="isSubmitting" class="px-6 py-2.5 rounded-xl bg-brand-primary text-white text-xs font-semibold hover:bg-brand-primary-dark shadow-md shadow-brand-primary transition-all flex items-center gap-2 cursor-pointer">
                <span x-show="!isSubmitting">Simpan Soal</span>
                <span x-show="isSubmitting" x-cloak class="flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    Menyimpan...
                </span>
            </button>
        </div>
    </form>
</div>
@endsection
