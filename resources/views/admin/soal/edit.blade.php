@extends('layouts.app')

@section('title', 'Edit Soal — Admin')
@section('header', 'Edit Soal Ujian')

@section('content')
    <div x-data="{ isSubmitting: false }" class="max-w-4xl mx-auto space-y-6">

        <!-- NAVIGATION HEADER -->
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.soal.index') }}"
                class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali ke Bank Soal
            </a>
        </div>

        <!-- CARD HEADER EDIT DATA SOAL -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex items-center gap-3.5">
            <div class="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div class="space-y-0.5">
                <h2 class="text-base font-bold text-slate-800 tracking-tight leading-snug">
                    Edit Data Soal
                </h2>
                <p class="text-xs text-slate-500 leading-normal">
                    Perbarui pertanyaan, gambar pendukung, atau opsi jawaban di bawah ini.
                </p>
            </div>
        </div>

        <!-- NOTIFIKASI ERROR -->
        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <p class="font-bold">Gagal memperbarui data:</p>
                <ul class="list-disc list-inside pl-2 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- FORM EDIT SOAL (CARD BODY) -->
        <form method="POST" action="{{ route('admin.soal.update', $soal->id) }}" enctype="multipart/form-data"
            @submit="isSubmitting = true"
            class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Kategori Soal <span
                            class="text-rose-500">*</span></label>
                    <select name="kategori_soal_id" required
                        class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        @foreach ($kategoris as $kat)
                            <option value="{{ $kat->id }}"
                                {{ old('kategori_soal_id', $soal->kategori_soal_id) == $kat->id ? 'selected' : '' }}>
                                {{ $kat->nama_kategori }} ({{ $kat->target_peserta }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1 text-xs">Bobot Nilai Soal <span
                            class="text-rose-500">*</span></label>
                    <input type="number" min="1" name="bobot_nilai"
                        value="{{ old('bobot_nilai', $soal->bobot_nilai) }}" required
                        class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                </div>
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1 text-xs">Teks Pertanyaan <span
                        class="text-rose-500">*</span></label>
                <textarea name="pertanyaan" rows="3" required
                    class="w-full rounded-xl border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">{{ old('pertanyaan', $soal->pertanyaan) }}</textarea>
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1 text-xs">Gambar Pendukung / Topologi</label>
                @if ($soal->gambar)
                    <div class="mb-2">
                        <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal"
                            class="max-h-36 rounded-xl border border-slate-200">
                    </div>
                @endif
                <input type="file" name="gambar" accept="image/*"
                    class="w-full text-slate-500 text-xs file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 border border-slate-200 rounded-xl">
            </div>

            <!-- PILIHAN JAWABAN -->
            <div class="space-y-3 pt-1">
                <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pilihan Jawaban (Opsi)</h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi A <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="opsi_a" value="{{ old('opsi_a', $soal->opsi_a) }}" required
                            class="w-full rounded-xl border-slate-200 text-xs">
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi B <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="opsi_b" value="{{ old('opsi_b', $soal->opsi_b) }}" required
                            class="w-full rounded-xl border-slate-200 text-xs">
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi C <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="opsi_c" value="{{ old('opsi_c', $soal->opsi_c) }}" required
                            class="w-full rounded-xl border-slate-200 text-xs">
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi D <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="opsi_d" value="{{ old('opsi_d', $soal->opsi_d) }}" required
                            class="w-full rounded-xl border-slate-200 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="font-bold text-slate-700 block mb-1 text-xs">Opsi E (Opsional)</label>
                        <input type="text" name="opsi_e" value="{{ old('opsi_e', $soal->opsi_e) }}"
                            class="w-full rounded-xl border-slate-200 text-xs">
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 block mb-1 text-xs">Kunci Jawaban Benar <span
                                class="text-rose-500">*</span></label>
                        <select name="kunci_jawaban" required
                            class="w-full rounded-xl border-slate-200 text-xs font-bold text-emerald-700 uppercase">
                            <option value="a"
                                {{ old('kunci_jawaban', $soal->kunci_jawaban) == 'a' ? 'selected' : '' }}>Opsi A</option>
                            <option value="b"
                                {{ old('kunci_jawaban', $soal->kunci_jawaban) == 'b' ? 'selected' : '' }}>Opsi B</option>
                            <option value="c"
                                {{ old('kunci_jawaban', $soal->kunci_jawaban) == 'c' ? 'selected' : '' }}>Opsi C</option>
                            <option value="d"
                                {{ old('kunci_jawaban', $soal->kunci_jawaban) == 'd' ? 'selected' : '' }}>Opsi D</option>
                            <option value="e"
                                {{ old('kunci_jawaban', $soal->kunci_jawaban) == 'e' ? 'selected' : '' }}>Opsi E</option>
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label class="font-bold text-slate-700 block mb-1 text-xs">Pembahasan Soal (Opsional)</label>
                <textarea name="pembahasan" rows="2.5" class="w-full rounded-xl border-slate-200 text-xs">{{ old('pembahasan', $soal->pembahasan) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <a href="{{ route('admin.soal.index') }}"
                    class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200 transition-colors">
                    Batal
                </a>
                <button type="submit" :disabled="isSubmitting"
                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition-all flex items-center gap-2">
                    <span x-show="!isSubmitting">Perbarui Soal</span>
                    <span x-show="isSubmitting" x-cloak class="flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        Memperbarui...
                    </span>
                </button>
            </div>
        </form>
    </div>
@endsection
