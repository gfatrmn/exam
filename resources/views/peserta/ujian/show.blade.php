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
     class="min-h-screen bg-[#F8FAFC] text-slate-800 font-sans select-none pb-12">

    <!-- NAVBAR UJIAN STICKY (PINDAH KE NAVBAR UTAMA) -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40 px-4 sm:px-8 py-3 flex items-center justify-between shadow-xs mb-8">
        <div class="flex items-center gap-3">
            <h1 class="text-base sm:text-lg font-bold text-blue-700 tracking-tight truncate max-w-xs sm:max-w-md">
                {{ $ujian->judul }}
            </h1>
            <div class="hidden sm:flex items-center gap-1.5 px-3 py-1 bg-slate-100 rounded-full text-slate-500 text-xs font-semibold">
                <span class="w-2 h-2 rounded-full" :class="isSaving ? 'bg-amber-500 animate-ping' : 'bg-emerald-500'"></span>
                <span x-text="isSaving ? 'Menyimpan...' : 'Jawaban tersimpan'">Jawaban tersimpan</span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <!-- TIMER COUNTDOWN -->
            <div class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-lg flex items-center gap-2 font-mono text-sm font-bold transition-colors"
                 :class="remainingSeconds < 300 ? 'bg-rose-50 text-rose-600 animate-pulse' : 'bg-blue-50 text-blue-600'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-text="formatTime(remainingSeconds)">00:00</span>
            </div>

            <!-- BUTTON SELESAI UJIAN -->
            <button @click="confirmSubmit()"
                    :disabled="isSubmitting"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 sm:px-5 py-2 sm:py-2.5 rounded-lg shadow-xs transition cursor-pointer disabled:opacity-50">
                Selesai Ujian
            </button>
        </div>
    </header>

    <!-- MAIN CONTENT AREA -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- KIRI: AREA SOAL (COL SPAN 8) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- HEADER NOMOR SOAL & PROGRESS BAR -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-slate-900 tracking-tight">
                        Soal <span x-text="currentStep">1</span> dari {{ $totalSoalCount }}
                    </h2>
                    <span class="text-xs font-semibold text-slate-500" x-text="progressPercentage + '% Selesai'">0% Selesai</span>
                </div>
                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                    <div class="h-full bg-blue-600 transition-all duration-300 rounded-full" :style="'width: ' + progressPercentage + '%'"></div>
                </div>
            </div>

            <!-- CONTAINER CARD SOAL & OPSI JAWABAN -->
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
                     class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-6">

                    <!-- PERTANYAAN SOAL -->
                    <div class="space-y-4">
                        @if(!empty($soal->gambar))
                            <div class="max-w-md rounded-lg overflow-hidden border border-slate-200">
                                <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal" class="w-full h-auto object-cover" loading="lazy">
                            </div>
                        @endif

                        <div class="text-slate-900 font-semibold text-sm sm:text-base leading-relaxed">
                            {!! $soal->pertanyaan !!}
                        </div>
                    </div>

                    <!-- PILIHAN JAWABAN -->
                    <div class="space-y-3 pt-4 border-t border-slate-100">
                        @foreach ($urutanPilihanIds as $pilihanIndex => $pilihanId)
                            @php
                                $pilihan = $pilihans->get($pilihanId);
                                if (!$pilihan) continue;
                                $labelOption = chr(65 + $pilihanIndex);
                            @endphp

                            <button @click="selectAnswer({{ $soal->id }}, {{ $pilihan->id }})"
                                    :class="answers[{{ $soal->id }}] == {{ $pilihan->id }} ? 'border-blue-600 bg-blue-50/60 ring-2 ring-blue-500/20' : 'border-slate-200/90 hover:bg-slate-50'"
                                    class="w-full flex items-start gap-4 p-4 rounded-lg border text-left transition-all duration-150 cursor-pointer select-none">

                                <div :class="answers[{{ $soal->id }}] == {{ $pilihan->id }} ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'"
                                     class="w-7 h-7 shrink-0 rounded flex items-center justify-center font-bold text-xs transition-colors">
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

            <!-- BOTTOM ACTION BUTTONS -->
            <div class="flex items-center justify-between pt-2">
                <button @click="currentStep > 1 ? currentStep-- : null"
                        :disabled="currentStep === 1"
                        :class="currentStep === 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-50 text-slate-700'"
                        class="px-5 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-bold transition flex items-center gap-2 shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Sebelumnya</span>
                </button>

                <button @click="toggleBookmark(getCurrentSoalId())"
                        :class="bookmarks[getCurrentSoalId()] ? 'text-amber-600' : 'text-blue-600 hover:text-blue-700'"
                        class="flex items-center gap-2 text-xs font-bold transition cursor-pointer">
                    <svg class="w-4 h-4" :class="bookmarks[getCurrentSoalId()] ? 'fill-amber-500 text-amber-600' : 'text-blue-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    <span x-text="bookmarks[getCurrentSoalId()] ? 'Ditandai' : 'Tandai Soal'">Tandai Soal</span>
                </button>

                <button @click="currentStep < {{ $totalSoalCount }} ? currentStep++ : null"
                        :disabled="currentStep === {{ $totalSoalCount }}"
                        :class="currentStep === {{ $totalSoalCount }} ? 'opacity-40 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs'"
                        class="px-6 py-2.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>

        </div>

        <!-- KANAN: SIDEBAR NAVIGASI SOAL (COL SPAN 4) -->
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-xs p-6 sticky top-20">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Navigasi Soal</h3>

            <!-- LEGEND INDIKATOR STATUS -->
            <div class="grid grid-cols-3 gap-y-2.5 text-[11px] font-medium text-slate-500 border-b border-slate-100 pb-4 mb-5">
                <div class="flex items-center gap-1.5">
                    <div class="w-3 h-3 rounded-xs bg-blue-600"></div>
                    <span>Aktif</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div class="w-3 h-3 rounded-xs bg-emerald-600"></div>
                    <span>Terjawab</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div class="w-3 h-3 rounded-xs bg-slate-200"></div>
                    <span>Kosong</span>
                </div>
                <div class="flex items-center gap-1.5 col-span-3">
                    <div class="w-3 h-3 rounded-xs bg-amber-500"></div>
                    <span>Ditandai</span>
                </div>
            </div>

            <!-- GRID BUTTON NOMOR SOAL -->
            <div class="grid grid-cols-5 gap-2">
                @foreach ($ujianSoals as $index => $item)
                    @php $sId = $item->soal_id; @endphp
                    <button @click="currentStep = {{ $index + 1 }}"
                            :class="getGridButtonClass({{ $index + 1 }}, {{ $sId }})"
                            class="w-10 h-10 rounded flex items-center justify-center font-bold text-xs transition cursor-pointer">
                        {{ $index + 1 }}
                    </button>
                @endforeach
            </div>
        </div>

    </main>

</div>

<!-- ALPINE JS ENGINE HANDLER -->
<script>
function examEngine(initialSeconds, initialAnswers, initialBookmarks, totalQuestions, saveUrl, logUrl, submitUrl) {
    return {
        remainingSeconds: Math.floor(initialSeconds),
        currentStep: 1,
        totalQuestions: totalQuestions,
        answers: initialAnswers || {},
        bookmarks: initialBookmarks || {},
        isSaving: false,
        isSubmitting: false,
        csrfToken: '{{ csrf_token() }}',
        soalMapping: [
            @foreach($ujianSoals as $index => $item)
                { step: {{ $index + 1 }}, soalId: {{ $item->soal_id }} },
            @endforeach
        ],

        initEngine() {
            // Countdown Timer
            const timer = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(timer);
                    if (!this.isSubmitting) {
                        alert('Waktu ujian telah habis! Sistem akan mengirimkan jawaban Anda.');
                        this.forceSubmit();
                    }
                }
            }, 1000);

            // Anti-Cheating Event Logger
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
            // Blokir Shortcut DevTools (F12, Ctrl+Shift+I, Ctrl+Shift+J)
            if (e.keyCode === 123 || (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74))) {
                e.preventDefault();
            }
        },

        getCurrentSoalId() {
            const current = this.soalMapping.find(m => m.step === this.currentStep);
            return current ? current.soalId : null;
        },

        get progressPercentage() {
            const answeredCount = Object.keys(this.answers).filter(k => this.answers[k] !== null && this.answers[k] !== undefined).length;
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
            if (this.currentStep === step) {
                return 'bg-white border-2 border-blue-600 text-blue-600 font-bold shadow-xs';
            }
            if (this.bookmarks[soalId]) {
                return 'bg-amber-500 text-white font-bold';
            }
            if (this.answers[soalId]) {
                return 'bg-emerald-600 text-white font-bold';
            }
            return 'bg-slate-200 text-slate-700 hover:bg-slate-300';
        },

        confirmSubmit() {
            if (this.isSubmitting) return;

            const answeredCount = Object.keys(this.answers).filter(k => this.answers[k] !== null).length;
            const unAnswered = this.totalQuestions - answeredCount;

            let confirmMessage = 'Apakah Anda yakin ingin menyelesaikan ujian ini?';
            if (unAnswered > 0) {
                confirmMessage = `Masih ada ${unAnswered} soal yang belum dijawab. Yakin ingin menyelesaikan ujian?`;
            }

            if (confirm(confirmMessage)) {
                this.forceSubmit();
            }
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
