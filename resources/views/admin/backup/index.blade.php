@extends('layouts.app')

@section('title', 'Backup & Restore Database — Portal Seleksi PKL')
@section('header', 'Backup & Restore Database')

@section('content')
<div x-data="{
    restoreModal: false,
    isRestoring: false,
    selectedFileName: ''
}" class="max-w-4xl mx-auto space-y-6">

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

    <!-- STATISTIK DATABASE -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs space-y-1">
            <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Info Database</span>
            <p class="text-base font-black text-slate-900 truncate">{{ $dbName }}</p>
            <p class="text-xs text-slate-500 font-medium">{{ $totalTables }} Tabel Terdaftar</p>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs space-y-1">
            <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Estimasi Ukuran Data</span>
            <p class="text-base font-black text-brand-primary font-mono">{{ number_format($dbSizeMb, 2) }} MB</p>
            <p class="text-xs text-slate-500 font-medium">Struktur &amp; Isi Record</p>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs space-y-1">
            <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Backup Terakhir</span>
            <p class="text-xs font-bold text-slate-800 truncate">
                {{ $lastBackupLog ? $lastBackupLog->created_at->format('d M Y, H:i') : 'Belum Ada' }}
            </p>
            <p class="text-[11px] text-slate-400 truncate">
                {{ $lastBackupLog && $lastBackupLog->user ? 'Oleh: ' . $lastBackupLog->user->name : 'Oleh: System' }}
            </p>
        </div>
    </div>

    <!-- CARD BACKUP ON-CLICK -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 text-brand-primary flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Unduh Cadangan Database (.SQL)</h3>
                </div>
                <p class="text-xs text-slate-500">Unduh seluruh berkas dump database SQL (skema &amp; data) untuk diarsipkan secara aman.</p>
            </div>

            <a href="{{ route('admin.backup.download') }}"
                class="w-full sm:w-auto px-6 py-3 rounded-full bg-brand-primary text-white text-xs font-bold hover:bg-brand-primary-dark shadow-md shadow-brand-primary active:scale-95 transition-all flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh Database Dump (.sql)
            </a>
        </div>

        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1.5 text-slate-600">
            <p class="font-bold text-slate-800 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Petunjuk Pemeliharaan Database:
            </p>
            <ul class="list-disc list-inside space-y-1 pl-1 text-[11px] text-slate-500">
                <li>Berkas hasil backup berbentuk kueri SQL murni yang dapat diimpor langsung via phpMyAdmin atau MySQL Client.</li>
                <li>Disarankan mengunduh cadangan secara berkala sebelum melakukan perubahan besar atau sebelum jadwal ujian dilaksanakan.</li>
            </ul>
        </div>
    </div>

    <!-- CARD RESTORE DATABASE -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-5">
        <div class="border-b border-slate-100 pb-4">
            <div class="inline-flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">Restore Database dari Berkas SQL</h3>
            </div>
            <p class="text-xs text-slate-500 mt-1">Impor dan pulihkan data dari berkas cadangan database `.sql` yang telah diunduh sebelumnya.</p>
        </div>

        <!-- FORM RESTORE -->
        <form id="restoreForm" action="{{ route('admin.backup.restore') }}" method="POST" enctype="multipart/form-data" class="space-y-4" @submit.prevent="restoreModal = true">
            @csrf

            <div class="space-y-2">
                <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">Pilih Berkas SQL Backup</label>
                <div class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <input type="file" name="backup_file" id="backup_file" accept=".sql,.txt" required
                        @change="selectedFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                        class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-primary-light file:text-brand-primary hover:file:bg-brand-primary hover:file:text-white transition cursor-pointer">
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit" :disabled="!selectedFileName"
                    class="px-6 py-2.5 rounded-full bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-600/20 active:scale-95 disabled:opacity-50 transition cursor-pointer flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Proses Restore Database
                </button>
            </div>
        </form>
    </div>

    <!-- MODAL KONFIRMASI RESTORE (HIGH DANGER) -->
    <template x-teleport="body">
        <div x-show="restoreModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div @click.outside="restoreModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl border border-slate-100 my-auto text-center">
                <div class="w-14 h-14 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>

                <div class="space-y-1">
                    <h3 class="text-base font-extrabold text-slate-900">PERINGATAN: Restore Database!</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Proses ini akan menimpa seluruh data tabel yang ada saat ini dengan data dari berkas <span class="font-bold text-slate-900 font-mono" x-text="selectedFileName"></span>. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <div class="p-3 bg-amber-50 border border-amber-200 rounded-2xl text-[11px] text-amber-800 font-semibold text-left">
                    Pastikan tidak ada ujian yang sedang berlangsung saat proses restore dijalankan.
                </div>

                <div class="flex items-center justify-center gap-3 pt-2">
                    <button type="button" @click="restoreModal = false" class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-xs hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
                    <button type="button" @click="isRestoring = true; document.getElementById('restoreForm').submit()" :disabled="isRestoring"
                        class="px-6 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 transition-all cursor-pointer flex items-center gap-2">
                        <span x-show="!isRestoring">Ya, Lanjutkan Restore</span>
                        <span x-show="isRestoring" x-cloak class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Memproses Restore...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection
