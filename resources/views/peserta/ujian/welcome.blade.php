@extends('layouts.app')

@section('title', 'Petunjuk dan Aturan Ujian — ' . $ujian->judul)

@section('content')
<div class="max-w-3xl mx-auto py-6 px-4 space-y-6" x-data="{ agreed: false }">

    <!-- JUDUL UTAMA -->
    <div class="text-center space-y-1">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-blue-600 tracking-tight">
            {{ $ujian->judul }}
        </h1>
        <p class="text-sm font-semibold text-slate-600">
            Petunjuk dan Aturan Ujian
        </p>
    </div>

    <!-- BOX CARD UTAMA (CONTAINER INSTRUKSI) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">

        <!-- SUB-HEADING -->
        <h3 class="text-sm font-bold text-slate-800">
            Harap perhatikan instruksi berikut sebelum memulai:
        </h3>

        <!-- DAFTAR POIN PETUNJUK -->
        <div class="space-y-5">

            <!-- Poin 1: Koneksi -->
            <div class="flex items-start gap-4">
                <div class="p-1.5 rounded-lg text-blue-600 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/></svg>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-800">Pastikan Koneksi Stabil</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Ujian membutuhkan koneksi internet yang stabil agar jawaban dapat tersimpan dengan baik.
                    </p>
                </div>
            </div>

            <!-- Poin 2: Daya Perangkat -->
            <div class="flex items-start gap-4">
                <div class="p-1.5 rounded-lg text-blue-600 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M12 6v6m8-2a2 2 0 00-2-2H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8z"/></svg>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-800">Daya Perangkat Mencukupi</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Pastikan baterai laptop/perangkat Anda terisi penuh atau terhubung ke pengisi daya selama ujian berlangsung.
                    </p>
                </div>
            </div>

            <!-- Poin 3: Jangan Tutup Halaman -->
            <div class="flex items-start gap-4">
                <div class="p-1.5 rounded-lg text-blue-600 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-800">Jangan Tutup Halaman</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Jangan menutup tab atau browser selama ujian berlangsung. Menutup halaman dapat membatalkan sesi Anda.
                    </p>
                </div>
            </div>

            <!-- Poin 4: Penyimpanan Otomatis -->
            <div class="flex items-start gap-4">
                <div class="p-1.5 rounded-lg text-blue-600 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-800">Penyimpanan Otomatis</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Jawaban Anda akan disimpan secara otomatis setiap kali Anda memilih atau mengubah pilihan ganda.
                    </p>
                </div>
            </div>

            <!-- Poin 5: Batas Waktu -->
            <div class="flex items-start gap-4">
                <div class="p-1.5 rounded-lg text-blue-600 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-800">Batas Waktu</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Perhatikan sisa waktu di bagian atas layar. Ujian akan tertutup otomatis saat waktu habis.
                    </p>
                </div>
            </div>

            <!-- Poin 6: Final Setelah Submit -->
            <div class="flex items-start gap-4">
                <div class="p-1.5 rounded-lg text-blue-600 shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-800">Final Setelah Submit</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Setelah Anda menekan tombol "Selesai", jawaban tidak dapat diubah kembali dengan alasan apapun.
                    </p>
                </div>
            </div>

        </div>

        <!-- BOX PERHATIAN AMBER -->
        <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200/80 flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="space-y-0.5">
                <h4 class="text-xs font-bold text-amber-900">Perhatian</h4>
                <p class="text-xs text-amber-800/90 leading-relaxed">
                    Waktu ujian akan mulai dihitung mundur tepat setelah Anda menekan tombol <strong class="font-bold">"Mulai Ujian"</strong> di bawah. Pastikan Anda sudah siap.
                </p>
            </div>
        </div>

        <hr class="border-slate-100">

        <!-- FORM KONFIRMASI CHECKBOX & TOMBOL MULAI -->
        <form action="{{ route('peserta.ujian.start', $ujian->id) }}" method="POST" class="space-y-5">
            @csrf

            <!-- Checkbox Konfirmasi -->
            <label class="flex items-center gap-3 cursor-pointer select-none">
                <input type="checkbox"
                       x-model="agreed"
                       class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300 transition">
                <span class="text-xs font-semibold text-slate-700">
                    Saya telah membaca dan memahami petunjuk ujian
                </span>
            </label>

            <!-- Tombol Mulai Ujian -->
            <button type="submit"
                    :disabled="!agreed"
                    :class="agreed ? 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer shadow-md shadow-blue-500/20' : 'bg-blue-300 text-white cursor-not-allowed'"
                    class="w-full py-3 rounded-xl font-bold text-xs transition-all duration-200 text-center">
                Mulai Ujian
            </button>
        </form>

    </div>

</div>
@endsection
