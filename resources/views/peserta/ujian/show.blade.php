@extends('layouts.app')

@section('title', $ujian->judul)

<!-- Sembunyikan Sidebar & Navbar standar agar fokus ke Mode Ujian -->
@section('hide_sidebar', true)

@section('content')
@php
    $sisaDetik = $attempt->expired_at ? max(0, (int) now()->diffInSeconds($attempt->expired_at, false)) : ((int) $ujian->durasi_menit * 60);
    $totalSoalCount = count($ujianSoals);
@endphp

<div x-data="examEngine({{ $sisaDetik }}, {{ json_encode($jawabans ?? (object)[]) }}, {{ json_encode($bookmarks ?? (object)[]) }}, {{ $totalSoalCount }}, '{{ route('peserta.ujian.save-answer', $ujian->id) }}', '{{ route('peserta.ujian.log-event', $ujian->id) }}', '{{ route('peserta.ujian.submit', $ujian->id) }}')"
     x-init="initEngine()"
     @contextmenu.prevent
     @copy.prevent
     @paste.prevent
     @keydown.window="handleKeyboard($event)"
     @offline.window="isOnline = false"
     @online.window="isOnline = true"
     class="h-screen w-screen overflow-hidden bg-[#F8FAFC] text-slate-800 font-sans select-none flex flex-col relative">

    <!-- ========================================================================= -->
    <!-- 1. BANNER STATUS KONEKSI INTERNET (OFFLINE & ONLINE RECOVERY) -->
    <!-- ========================================================================= -->
    <div class="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-full max-w-xl px-4 transition-all duration-300 pointer-events-none">
        <div x-show="!isOnline" x-transition
             class="bg-amber-50/95 backdrop-blur-md border border-amber-200 rounded-xl p-3 flex items-center gap-3 shadow-lg text-amber-900 pointer-events-auto">
            <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div class="text-xs">
                <p class="font-bold text-amber-950">⚠️ Koneksi internet terputus</p>
                <p class="text-amber-700 mt-0.5">Pekerjaan Anda disimpan secara lokal. Menunggu koneksi kembali...</p>
            </div>
        </div>

        <div x-show="isOnline && showOnlineNotice" x-transition
             class="bg-emerald-50/95 backdrop-blur-md border border-emerald-200 rounded-xl p-3 flex items-center gap-3 shadow-lg text-emerald-900 pointer-events-auto">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <div class="text-xs">
                <p class="font-bold text-emerald-950">✓ Koneksi kembali</p>
                <p class="text-emerald-700 mt-0.5">Sinkronisasi jawaban berhasil dilakukan.</p>
            </div>
        </div>
    </div>

    <!-- NAVBAR UJIAN COMPACT (FIXED HEADER) -->
    <header class="bg-white border-b border-slate-200 shrink-0 px-4 sm:px-8 py-2.5 flex items-center justify-between shadow-xs z-30">
        <div class="flex items-center gap-3">
            <h1 class="text-base font-extrabold text-blue-700 tracking-tight truncate max-w-xs sm:max-w-md">
                {{ $ujian->judul }}
            </h1>
            <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-0.5 bg-slate-100 rounded-full text-slate-500 text-[11px] font-semibold">
                <span class="w-2 h-2 rounded-full" :class="isSaving ? 'bg-amber-500 animate-ping' : 'bg-emerald-500'"></span>
                <span x-text="isSaving ? 'Menyimpan...' : 'Jawaban tersimpan'">Jawaban tersimpan</span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <!-- TIMER COUNTDOWN -->
            <div class="px-3 py-1.5 rounded-lg flex items-center gap-2 font-mono text-xs sm:text-sm font-bold transition-colors"
                 :class="remainingSeconds < 300 ? 'bg-rose-50 text-rose-600 animate-pulse' : 'bg-blue-50 text-blue-600'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-text="formatTime(remainingSeconds)">00:00</span>
            </div>

            <!-- BUTTON SELESAI UJIAN -->
            <button @click="showConfirmModal = true"
                    :disabled="isSubmitting"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-xs transition cursor-pointer disabled:opacity-50">
                Selesai Ujian
            </button>
        </div>
    </header>

    <!-- MAIN CONTENT AREA (FLEX-1 FIT SCREEN) -->
    <main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 min-h-0 overflow-hidden">

        <!-- KIRI: AREA SOAL (COL SPAN 9 - EKSTRA LUAS) -->
        <div class="lg:col-span-9 flex flex-col min-h-0 h-full">

            <!-- HEADER NOMOR SOAL & PROGRESS BAR -->
            <div class="space-y-1.5 shrink-0 mb-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
                        Soal <span x-text="currentStep">1</span> dari {{ $totalSoalCount }}
                    </h2>
                    <span class="text-xs font-semibold text-slate-500" x-text="progressPercentage + '% Selesai'">0% Selesai</span>
                </div>
                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                    <div class="h-full bg-blue-600 transition-all duration-300 rounded-full" :style="'width: ' + progressPercentage + '%'"></div>
                </div>
            </div>

            <!-- CONTAINER CARD SOAL & OPSI JAWABAN (INTERNAL SCROLL IF OVERFLOW) -->
            <div class="flex-1 bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 sm:p-7 min-h-0 overflow-y-auto custom-scrollbar relative">
                @foreach ($ujianSoals as $index => $item)
                    @php
                        $soal = $item->soal;
                        $urutanPilihanIds = is_array($item->urutan_pilihan_ids)
                            ? $item->urutan_pilihan_ids
                            : (json_decode($item->urutan_pilihan_ids, true) ?? $soal->pilihanJawabans->pluck('id')->toArray());
                        $pilihans = $soal->pilihanJawabans->keyBy('id');
                    @endphp

                    <div x-show="currentStep === {{ $index + 1 }}"
                         x-transition.opacity
                         class="space-y-6">

                        <!-- PERTANYAAN SOAL -->
                        <div class="space-y-3">
                            @if(!empty($soal->gambar))
                                <div class="max-w-xs rounded-lg overflow-hidden border border-slate-200">
                                    <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal" class="w-full h-auto object-cover" loading="lazy">
                                </div>
                            @endif

                            <div class="text-slate-900 font-semibold text-sm sm:text-base leading-relaxed">
                                {!! $soal->pertanyaan !!}
                            </div>
                        </div>

                        <!-- PILIHAN JAWABAN -->
                        <div class="space-y-2.5 pt-3 border-t border-slate-100">
                            @foreach ($urutanPilihanIds as $pilihanIndex => $pilihanId)
                                @php
                                    $pilihan = $pilihans->get($pilihanId);
                                    if (!$pilihan) continue;
                                    $labelOption = chr(65 + $pilihanIndex);
                                @endphp

                                <button @click="selectAnswer({{ $soal->id }}, {{ $pilihan->id }})"
                                        :class="answers[{{ $soal->id }}] == {{ $pilihan->id }} ? 'border-blue-600 bg-blue-50/60 ring-2 ring-blue-500/20' : 'border-slate-200/90 hover:bg-slate-50'"
                                        class="w-full flex items-start gap-3.5 p-3.5 rounded-xl border text-left transition-all duration-150 cursor-pointer select-none">

                                    <div :class="answers[{{ $soal->id }}] == {{ $pilihan->id }} ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'"
                                         class="w-6 h-6 shrink-0 rounded-lg flex items-center justify-center font-bold text-xs transition-colors mt-0.5">
                                        {{ $labelOption }}
                                    </div>

                                    <div class="text-xs sm:text-sm text-slate-800 leading-snug pt-0.5 flex-1 font-medium">
                                        {!! $pilihan->teks_pilihan !!}
                                    </div>
                                </button>
                            @endforeach
                        </div>

                    </div>
                @endforeach
            </div>

            <!-- BOTTOM ACTION BUTTONS -->
            <div class="flex items-center justify-between pt-3 shrink-0">
                <button @click="currentStep > 1 ? currentStep-- : null"
                        :disabled="currentStep === 1"
                        :class="currentStep === 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-50 text-slate-700'"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold transition flex items-center gap-2 shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Sebelumnya</span>
                </button>

                <button @click="toggleBookmark(getCurrentSoalId())"
                        :class="bookmarks[getCurrentSoalId()] ? 'text-amber-600 bg-amber-50 px-3 py-1.5 rounded-xl border border-amber-200' : 'text-slate-600 hover:text-slate-800 px-3 py-1.5'"
                        class="flex items-center gap-1.5 text-xs font-bold transition cursor-pointer">
                    <svg class="w-4 h-4" :class="bookmarks[getCurrentSoalId()] ? 'fill-amber-500 text-amber-600' : 'text-slate-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    <span x-text="bookmarks[getCurrentSoalId()] ? 'Ditandai' : 'Tandai Soal'">Tandai Soal</span>
                </button>

                <button @click="currentStep < {{ $totalSoalCount }} ? currentStep++ : null"
                        :disabled="currentStep === {{ $totalSoalCount }}"
                        :class="currentStep === {{ $totalSoalCount }} ? 'opacity-40 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs'"
                        class="px-5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>

        </div>

        <!-- KANAN: SIDEBAR NAVIGASI SOAL -->
        <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/90 shadow-xs p-4 flex flex-col h-full min-h-0">
            <h3 class="text-xs font-extrabold text-slate-900 mb-2.5 shrink-0 uppercase tracking-wider">NAVIGASI SOAL</h3>

            <!-- LEGEND INDIKATOR STATUS -->
            <div class="grid grid-cols-2 gap-2 text-[10px] font-semibold text-slate-500 border-b border-slate-100 pb-3 mb-3 shrink-0">
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-xs bg-blue-600 inline-block shadow-2xs"></span>
                    <span>Aktif</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600 inline-block shadow-2xs"></span>
                    <span>Terjawab</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-xs bg-amber-500 inline-block shadow-2xs"></span>
                    <span>Ditandai</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-xs bg-indigo-50 border border-indigo-200 inline-block shadow-2xs"></span>
                    <span>Kosong</span>
                </div>
            </div>

            <!-- GRID BUTTON NOMOR SOAL (KOTAK PRESISI DENGAN ROUNDED-MD DENGAN MODEL TANPA BORDER OUTLINE AKTIF) -->
            <div class="flex-1 overflow-y-auto pr-1 custom-scrollbar">
                <div class="grid grid-cols-5 gap-2 justify-items-center">
                    @foreach ($ujianSoals as $index => $item)
                        @php $sId = $item->soal_id; @endphp
                        <button @click="currentStep = {{ $index + 1 }}"
                                :class="getGridButtonClass({{ $index + 1 }}, {{ $sId }})"
                                class="w-10 h-10 rounded-md flex items-center justify-center font-extrabold text-xs transition-all duration-150 cursor-pointer shrink-0">
                            {{ $index + 1 }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

    </main>

    <!-- ========================================================================= -->
    <!-- MODAL DIALOGS (MEMULIHKAN, KONFIRMASI, WAKTU HABIS) -->
    <!-- ========================================================================= -->
    <div x-show="isRestoring" x-transition class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl text-center space-y-4">
            <div class="w-14 h-14 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">Memulihkan Ujian</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Memuat kembali sesi ujian Anda yang sebelumnya terputus.</p>
            </div>
            <div class="bg-slate-50 rounded-2xl p-3.5 text-xs space-y-2 border border-slate-100">
                <div class="flex justify-between items-center text-slate-500">
                    <span>Posisi Terakhir</span>
                    <span class="font-bold text-blue-600" x-text="'Soal No. ' + currentStep">Soal No. 1</span>
                </div>
                <div class="flex justify-between items-center text-slate-500">
                    <span>Sisa Waktu</span>
                    <span class="font-mono font-bold text-slate-800" x-text="formatTime(remainingSeconds)">00:00</span>
                </div>
            </div>
            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                <div class="bg-blue-600 h-full transition-all duration-300 rounded-full" :style="'width: ' + restoreProgress + '%'"></div>
            </div>
        </div>
    </div>

    <div x-show="showConfirmModal" x-transition class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Selesaikan Ujian?</h3>
            </div>
            <div class="p-5 space-y-3">
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Anda akan mengakhiri sesi ujian ini. Pastikan semua jawaban telah diperiksa kembali.
                </p>
                <div class="bg-slate-50 rounded-2xl p-3.5 text-xs space-y-2.5 border border-slate-100">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600">Belum Dijawab</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold" x-text="unansweredCount">0</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600">Ragu-ragu (Marked)</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-700 font-bold" x-text="bookmarkedCount">0</span>
                    </div>
                </div>
            </div>
            <div class="p-4 bg-slate-50/50 border-t border-slate-100 flex items-center justify-end gap-3">
                <button @click="showConfirmModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button @click="confirmSubmitAndRedirect()" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md shadow-blue-500/20 transition cursor-pointer">
                    Selesai & Kirim
                </button>
            </div>
        </div>
    </div>

    <div x-show="isTimeUpModal" x-transition class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl text-center space-y-5">
            <div class="w-14 h-14 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">Waktu Ujian Habis</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Sesi ujian telah berakhir. Jawaban Anda sedang diproses secara otomatis.</p>
            </div>
            <div class="flex flex-col items-center gap-2 pt-1">
                <div class="w-6 h-6 border-3 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                <span class="text-xs font-semibold text-slate-500">Mengirim Jawaban...</span>
            </div>
        </div>
    </div>

</div>

<style>
/* CSS Scrollbar Halus Internal Card */
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94A3B8;
}
</style>

<!-- ALPINE JS ENGINE HANDLER -->
<script>
function examEngine(initialSeconds, initialAnswers, initialBookmarks, totalQuestions, saveUrl, logUrl, submitUrl) {
    return {
        remainingSeconds: Math.floor(initialSeconds),
        currentStep: 1,
        totalQuestions: totalQuestions,
        answers: (initialAnswers && typeof initialAnswers === 'object' && !Array.isArray(initialAnswers)) ? initialAnswers : {},
        bookmarks: (initialBookmarks && typeof initialBookmarks === 'object' && !Array.isArray(initialBookmarks)) ? initialBookmarks : {},
        isSaving: false,
        isSubmitting: false,
        isRestoring: true,
        restoreProgress: 10,
        isOnline: navigator.onLine,
        showOnlineNotice: false,
        showConfirmModal: false,
        isTimeUpModal: false,
        csrfToken: '{{ csrf_token() }}',
        soalMapping: [
            @foreach($ujianSoals as $index => $item)
                { step: {{ $index + 1 }}, soalId: {{ $item->soal_id }} },
            @endforeach
        ],

        get unansweredCount() {
            const answeredCount = Object.keys(this.answers).filter(k => this.answers[k] !== null && this.answers[k] !== undefined && this.answers[k] !== '').length;
            return Math.max(0, this.totalQuestions - answeredCount);
        },

        get bookmarkedCount() {
            return Object.keys(this.bookmarks).filter(k => this.bookmarks[k] === true).length;
        },

        initEngine() {
            let interval = setInterval(() => {
                if (this.restoreProgress < 100) {
                    this.restoreProgress += 30;
                } else {
                    clearInterval(interval);
                    this.isRestoring = false;
                }
            }, 150);

            this.$watch('isOnline', (val) => {
                if (val) {
                    this.showOnlineNotice = true;
                    setTimeout(() => { this.showOnlineNotice = false; }, 4000);
                }
            });

            const timer = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(timer);
                    if (!this.isSubmitting) {
                        this.showConfirmModal = false;
                        this.isTimeUpModal = true;
                        this.forceSubmit();
                    }
                }
            }, 1000);

            const logAntiCheat = (eventType) => {
                fetch(logUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ event_type: eventType })
                }).catch(() => {});
            };

            window.addEventListener('blur', () => logAntiCheat('window_blur'));
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) logAntiCheat('tab_hidden');
            });
        },

        handleKeyboard(e) {
            if (e.keyCode === 123 || (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74))) {
                e.preventDefault();
            }
        },

        getCurrentSoalId() {
            const current = this.soalMapping.find(m => m.step === this.currentStep);
            return current ? current.soalId : null;
        },

        get progressPercentage() {
            if (!this.totalQuestions || this.totalQuestions === 0) return 0;
            const answeredCount = Object.keys(this.answers).filter(k => this.answers[k] !== null && this.answers[k] !== undefined && this.answers[k] !== '').length;
            return Math.round((answeredCount / this.totalQuestions) * 100);
        },

        formatTime(seconds) {
            const sec = Math.max(0, Math.floor(seconds));
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            return [m, s].map(v => v < 10 ? '0' + v : v).join(':');
        },

        selectAnswer(soalId, pilihanJawabanId) {
            if (this.isSubmitting) return;

            this.answers[soalId] = pilihanJawabanId;
            this.isSaving = true;

            fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    soal_id: soalId,
                    pilihan_jawaban_id: pilihanJawabanId
                })
            })
            .finally(() => {
                setTimeout(() => { this.isSaving = false; }, 300);
            });
        },

        toggleBookmark(soalId) {
            if (!soalId || this.isSubmitting) return;
            this.bookmarks[soalId] = !this.bookmarks[soalId];
        },

        getGridButtonClass(step, soalId) {
            // 1. Soal Aktif yang sedang dibuka (Tanpa border luar/ring)
            if (this.currentStep === step) {
                return 'bg-blue-600 text-white font-extrabold shadow-sm';
            }
            // 2. Ditandai Ragu-ragu
            if (this.bookmarks[soalId]) {
                return 'bg-amber-500 text-white font-extrabold hover:bg-amber-600';
            }
            // 3. Terjawab
            if (this.answers[soalId] !== null && this.answers[soalId] !== undefined && this.answers[soalId] !== '') {
                return 'bg-emerald-600 text-white font-extrabold hover:bg-emerald-700';
            }
            // 4. Kosong / Belum Dijawab (Biru Muda Soft)
            return 'bg-indigo-50/80 text-slate-700 hover:bg-indigo-100/90 font-bold border border-indigo-100/80';
        },

        confirmSubmitAndRedirect() {
            this.showConfirmModal = false;
            this.forceSubmit();
        },

        forceSubmit() {
            if (this.isSubmitting) return;
            this.isSubmitting = true;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = submitUrl;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = this.csrfToken;

            form.appendChild(csrfInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
}
</script>
@endsection
