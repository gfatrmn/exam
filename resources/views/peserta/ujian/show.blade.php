@extends('layouts.app')

@section('title', $ujian->judul)

<!-- Sembunyikan Sidebar & Navbar standar agar fokus ke Mode Ujian -->
@section('hide_sidebar', true)

@section('content')
    @php
        $sisaDetik = $attempt->expired_at
            ? max(0, (int) now()->diffInSeconds($attempt->expired_at, false))
            : (int) $ujian->durasi_menit * 60;
        $totalSoalCount = count($ujianSoals);
    @endphp

    <div x-data="examEngine({{ $sisaDetik }}, {{ json_encode($jawabans ?? (object) []) }}, {{ json_encode($bookmarks ?? (object) []) }}, {{ $totalSoalCount }}, '{{ route('peserta.ujian.save-answer', $ujian->id) }}', '{{ route('peserta.ujian.log-event', $ujian->id) }}', '{{ route('peserta.ujian.submit', $ujian->id) }}')" x-init="initEngine()" @contextmenu.prevent @copy.prevent @paste.prevent
        @keydown.window="handleKeyboard($event)" @offline.window="isOnline = false" @online.window="isOnline = true"
        class="h-screen w-screen overflow-hidden bg-[#F8FAFC] text-slate-800 font-sans select-none flex flex-col relative">

        <!-- BANNER KONEKSI INTERNET -->
        <div
            class="fixed top-3 left-1/2 -translate-x-1/2 z-50 w-[92%] sm:w-full max-w-xl transition-all duration-300 pointer-events-none">
            <div x-show="!isOnline" x-transition
                class="bg-amber-50/95 backdrop-blur-md border border-amber-200 rounded-xl p-3 flex items-center gap-3 shadow-lg text-amber-900 pointer-events-auto">
                <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div class="text-[11px] sm:text-xs">
                    <p class="font-bold text-amber-950">⚠️ Koneksi internet terputus</p>
                    <p class="text-amber-700 mt-0.5">Pekerjaan disimpan secara lokal. Menunggu koneksi...</p>
                </div>
            </div>

            <div x-show="isOnline && showOnlineNotice" x-transition
                class="bg-emerald-50/95 backdrop-blur-md border border-emerald-200 rounded-xl p-3 flex items-center gap-3 shadow-lg text-emerald-900 pointer-events-auto">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <div class="text-[11px] sm:text-xs">
                    <p class="font-bold text-emerald-950">✓ Koneksi kembali</p>
                    <p class="text-emerald-700 mt-0.5">Sinkronisasi jawaban berhasil dilakukan.</p>
                </div>
            </div>
        </div>

        <!-- HEADER NAVBAR COMPACT -->
        <header
            class="bg-white border-b border-slate-200 shrink-0 px-3 sm:px-6 py-2 sm:py-2.5 flex items-center justify-between shadow-2xs z-30">
            <div class="flex items-center gap-2 min-w-0 pr-1">
                <h1
                    class="text-xs sm:text-base font-extrabold text-blue-700 tracking-tight truncate max-w-[110px] sm:max-w-md">
                    {{ $ujian->judul }}
                </h1>
                <div
                    class="hidden md:flex items-center gap-1.5 px-2.5 py-0.5 bg-slate-100 rounded-full text-slate-500 text-[11px] font-semibold shrink-0">
                    <span class="w-2 h-2 rounded-full"
                        :class="isSaving ? 'bg-amber-500 animate-ping' : 'bg-emerald-500'"></span>
                    <span x-text="isSaving ? 'Menyimpan...' : 'Jawaban tersimpan'"></span>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <!-- TIMER COUNTDOWN -->
                <div class="px-2.5 sm:px-3 py-1.5 rounded-lg flex items-center gap-1 font-mono text-xs sm:text-sm font-bold transition-colors"
                    :class="remainingSeconds < 300 ? 'bg-rose-50 text-rose-600 animate-pulse' : 'bg-blue-50 text-blue-600'">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-text="formatTime(remainingSeconds)">00:00</span>
                </div>

                <!-- TOMBOL BUKA NAVIGASI SOAL (MOBILE ONLY) -->
                <button @click="showMobileNavModal = true"
                    class="lg:hidden bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] sm:text-xs px-2.5 sm:px-3 py-1.5 rounded-lg transition flex items-center gap-1 border border-slate-200/80 cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    <span>Soal</span>
                </button>

                <!-- BUTTON SELESAI UJIAN -->
                <button @click="showConfirmModal = true" :disabled="isSubmitting"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] sm:text-xs px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg shadow-2xs transition cursor-pointer disabled:opacity-50 whitespace-nowrap">
                    Selesai
                </button>
            </div>
        </header>

        <!-- MAIN CONTENT AREA -->
        <main
            class="flex-1 max-w-7xl w-full mx-auto p-1.5 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-5 min-h-0 overflow-hidden">

            <!-- AREA SOAL & OPSI -->
            <div class="lg:col-span-9 flex flex-col min-h-0 h-full">

                <!-- HEADER NOMOR SOAL & PROGRESS BAR -->
                <div class="space-y-1 shrink-0 mb-1.5 sm:mb-3 px-1">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs sm:text-lg font-bold text-slate-900 tracking-tight">
                            Soal <span x-text="currentStep">1</span> <span
                                class="text-slate-500 font-medium text-xs sm:text-sm">dari {{ $totalSoalCount }}</span>
                        </h2>
                        <span class="text-[11px] sm:text-xs font-semibold text-slate-500"
                            x-text="progressPercentage + '% Selesai'"></span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-600 transition-all duration-300 rounded-full"
                            :style="'width: ' + progressPercentage + '%'"></div>
                    </div>
                </div>

                <!-- CONTAINER CARD SOAL & OPSI JAWABAN -->
                <div
                    class="flex-1 flex flex-col bg-white rounded-2xl border border-slate-200/90 shadow-2xs min-h-0 relative overflow-hidden">

                    <!-- AREA SCROLL KONTEN -->
                    <div class="flex-1 p-4 lg:p-5 overflow-y-auto custom-scrollbar">
                        @foreach ($ujianSoals as $index => $item)
                            @php
                                $soal = $item->soal;
                                $urutanPilihanIds = is_array($item->urutan_pilihan_ids)
                                    ? $item->urutan_pilihan_ids
                                    : json_decode($item->urutan_pilihan_ids, true) ??
                                        $soal->pilihanJawabans->pluck('id')->toArray();
                                $pilihans = $soal->pilihanJawabans->keyBy('id');
                            @endphp

                            <div x-show="currentStep === {{ $index + 1 }}" x-transition.opacity
                                class="space-y-5 lg:space-y-4 pb-2">

                                <!-- PERTANYAAN SOAL -->
                                <div class="space-y-2.5">
                                    @if (!empty($soal->gambar))
                                        <div
                                            class="max-w-[220px] lg:max-w-[200px] rounded-xl overflow-hidden border border-slate-200">
                                            <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal"
                                                class="w-full h-auto object-cover" loading="lazy">
                                        </div>
                                    @endif

                                    <div
                                        class="text-slate-900 font-semibold text-base lg:text-[15px] leading-relaxed break-words">
                                        {!! $soal->pertanyaan !!}
                                    </div>
                                </div>

                                <!-- PILIHAN JAWABAN -->
                                <div class="space-y-2.5 lg:space-y-2.5 pt-3 border-t border-slate-100">
                                    @foreach ($urutanPilihanIds as $pilihanIndex => $pilihanId)
                                        @php
                                            $pilihan = $pilihans->get($pilihanId);
                                            if (!$pilihan) {
                                                continue;
                                            }
                                            $labelOption = chr(65 + $pilihanIndex);
                                        @endphp

                                        <button @click="selectAnswer({{ $soal->id }}, {{ $pilihan->id }})"
                                            :class="answers[{{ $soal->id }}] == {{ $pilihan->id }} ?
                                                'border-blue-600 bg-blue-50/70 ring-1 ring-blue-500/20' :
                                                'border-slate-200/90 hover:bg-slate-50'"
                                            class="w-full flex items-center gap-3 p-3.5 lg:p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer select-none">

                                            <!-- BADGE HURUF (A, B, C...) -->
                                            <div :class="answers[{{ $soal->id }}] == {{ $pilihan->id }} ?
                                                'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'"
                                                class="w-7 h-7 lg:w-7 lg:h-7 shrink-0 rounded-xl flex items-center justify-center font-bold text-xs lg:text-sm transition-colors">
                                                {{ $labelOption }}
                                            </div>

                                            <!-- TEKS JAWABAN -->
                                            <div
                                                class="text-sm lg:text-sm text-slate-800 leading-snug flex-1 font-medium break-words">
                                                {!! $pilihan->teks_pilihan !!}
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- BOTTOM ACTION BUTTONS -->
                    <div
                        class="p-2 sm:p-3 border-t border-slate-100 bg-white rounded-b-2xl shrink-0 flex items-center justify-between gap-2 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.02)]">
                        <!-- Tombol Sebelumnya -->
                        <button @click="currentStep > 1 ? currentStep-- : null" :disabled="currentStep === 1"
                            :class="currentStep === 1 ? 'opacity-40 cursor-not-allowed bg-slate-50' :
                                'hover:bg-slate-50 bg-white text-slate-700 border-slate-200/90'"
                            class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Prev</span>
                        </button>

                        <!-- Tombol Tandai Soal -->
                        <button @click="toggleBookmark(getCurrentSoalId())"
                            :class="bookmarks[getCurrentSoalId()] ? 'text-amber-600 bg-amber-50 border-amber-200' :
                                'text-slate-600 bg-white border-slate-200/90 hover:bg-slate-50'"
                            class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl border flex items-center justify-center gap-1 text-xs font-bold transition cursor-pointer shadow-2xs">
                            <svg class="w-3.5 h-3.5"
                                :class="bookmarks[getCurrentSoalId()] ? 'fill-amber-500 text-amber-600' : 'text-slate-500'"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                            <span x-text="bookmarks[getCurrentSoalId()] ? 'Ditandai' : 'Ragu'"></span>
                        </button>

                        <!-- Tombol Berikutnya -->
                        <button @click="currentStep < {{ $totalSoalCount }} ? currentStep++ : null"
                            :disabled="currentStep === {{ $totalSoalCount }}"
                            :class="currentStep === {{ $totalSoalCount }} ? 'opacity-40 cursor-not-allowed bg-blue-400' :
                                'bg-blue-600 hover:bg-blue-700 text-white'"
                            class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer border border-transparent">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>
                    </div>
                </div>

            </div>

            <!-- SIDEBAR NAVIGASI SOAL DESKTOP -->
            <div
                class="hidden lg:flex lg:col-span-3 bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 flex-col h-full min-h-0">
                <h3 class="text-[11px] font-extrabold text-slate-900 mb-2 shrink-0 uppercase tracking-wider">NAVIGASI SOAL
                </h3>

                <!-- LEGEND INDIKATOR STATUS -->
                <div
                    class="grid grid-cols-2 gap-1.5 text-[10px] font-semibold text-slate-500 border-b border-slate-100 pb-2.5 mb-2.5 shrink-0">
                    <div class="flex items-center gap-1.5"><span
                            class="w-2.5 h-2.5 rounded-xs bg-blue-600"></span><span>Aktif</span></div>
                    <div class="flex items-center gap-1.5"><span
                            class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span><span>Terjawab</span></div>
                    <div class="flex items-center gap-1.5"><span
                            class="w-2.5 h-2.5 rounded-xs bg-amber-500"></span><span>Ditandai</span></div>
                    <div class="flex items-center gap-1.5"><span
                            class="w-2.5 h-2.5 rounded-xs bg-indigo-50 border border-indigo-200"></span><span>Kosong</span>
                    </div>
                </div>

                <!-- GRID BUTTON NOMOR SOAL DESKTOP -->
                <div class="flex-1 overflow-y-auto pr-1 custom-scrollbar">
                    <div class="grid grid-cols-5 gap-1.5 justify-items-center">
                        @foreach ($ujianSoals as $index => $item)
                            @php $sId = $item->soal_id; @endphp
                            <button @click="currentStep = {{ $index + 1 }}"
                                :class="getGridButtonClass({{ $index + 1 }}, {{ $sId }})"
                                class="w-8 h-8 rounded-md flex items-center justify-center font-extrabold text-[11px] transition-all duration-150 cursor-pointer shrink-0">
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

        </main>

        <!-- MODAL BOTTOM SHEET NAVIGASI SOAL (MOBILE 5 NOMOR 1 BARIS) -->
        <div x-show="showMobileNavModal" x-transition.opacity
            class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-end justify-center lg:hidden" x-cloak>
            <div @click.outside="showMobileNavModal = false"
                class="bg-white rounded-t-3xl w-full max-h-[80vh] flex flex-col p-4 space-y-3 shadow-2xl border-t border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                        </svg>
                        NAVIGASI SOAL UJIAN
                    </h3>
                    <button @click="showMobileNavModal = false"
                        class="text-slate-400 hover:text-slate-600 text-xs font-bold p-1">
                        ✕ Tutup
                    </button>
                </div>

                <div
                    class="grid grid-cols-4 gap-1 text-[10px] font-semibold text-slate-500 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-xs bg-blue-600"></span><span>Aktif</span></div>
                    <div class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-xs bg-emerald-600"></span><span>Terjawab</span></div>
                    <div class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-xs bg-amber-500"></span><span>Ditandai</span></div>
                    <div class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-xs bg-indigo-50 border border-indigo-200"></span><span>Kosong</span>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-1 custom-scrollbar">
                    <div class="grid grid-cols-5 gap-2.5 justify-items-center">
                        @foreach ($ujianSoals as $index => $item)
                            @php $sId = $item->soal_id; @endphp
                            <button @click="currentStep = {{ $index + 1 }}; showMobileNavModal = false;"
                                :class="getGridButtonClass({{ $index + 1 }}, {{ $sId }})"
                                class="w-11 h-11 rounded-lg flex items-center justify-center font-extrabold text-xs transition-all duration-150 cursor-pointer shrink-0">
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL RESTORE & CONFIRM SUBMIT -->
        <div x-show="isRestoring" x-transition
            class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
            <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl text-center space-y-4">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-slate-900">Memulihkan Ujian</h3>
                    <p class="text-[11px] text-slate-500 leading-relaxed">Memuat kembali sesi pengerjaan ujian Anda.</p>
                </div>
                <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                    <div class="bg-blue-600 h-full transition-all duration-300 rounded-full"
                        :style="'width: ' + restoreProgress + '%'"></div>
                </div>
            </div>
        </div>

        <div x-show="showConfirmModal" x-transition
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
            <div class="bg-white rounded-3xl max-w-sm w-full shadow-2xl overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Selesaikan Ujian?</h3>
                </div>
                <div class="p-4 space-y-2.5">
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Anda akan mengakhiri sesi ujian ini. Pastikan seluruh soal telah Anda periksa.
                    </p>
                    <div class="bg-slate-50 rounded-xl p-3 text-[11px] space-y-2 border border-slate-100">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Belum Dijawab</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold"
                                x-text="unansweredCount">0</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Ragu-ragu (Marked)</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-700 font-bold"
                                x-text="bookmarkedCount">0</span>
                        </div>
                    </div>
                </div>
                <div class="p-3 bg-slate-50/50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button @click="showConfirmModal = false"
                        class="px-3.5 py-1.5 text-[11px] font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button @click="confirmSubmitAndRedirect()"
                        class="px-4 py-1.5 text-[11px] font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md transition cursor-pointer">
                        Selesai & Kirim
                    </button>
                </div>
            </div>
        </div>

    </div>

    <style>
        /* CSS Scrollbar Halus Internal Card */
        .custom-scrollbar::-webkit-scrollbar {
            width: 3px;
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
                answers: (initialAnswers && typeof initialAnswers === 'object' && !Array.isArray(initialAnswers)) ?
                    initialAnswers : {},
                bookmarks: (initialBookmarks && typeof initialBookmarks === 'object' && !Array.isArray(initialBookmarks)) ?
                    initialBookmarks : {},
                isSaving: false,
                isSubmitting: false,
                isRestoring: true,
                restoreProgress: 10,
                isOnline: navigator.onLine,
                showOnlineNotice: false,
                showConfirmModal: false,
                showMobileNavModal: false,

                // Anti-cheat state tracking
                lastTabLogAt: 0,
                lastWindowLogAt: 0,
                lastSplitLogAt: 0,

                csrfToken: '{{ csrf_token() }}',
                soalMapping: [
                    @foreach ($ujianSoals as $index => $item)
                        {
                            step: {{ $index + 1 }},
                            soalId: {{ $item->soal_id }}
                        },
                    @endforeach
                ],

                get unansweredCount() {
                    const answeredCount = Object.keys(this.answers).filter(k => this.answers[k] !== null && this
                        .answers[k] !== undefined && this.answers[k] !== '').length;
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
                            setTimeout(() => {
                                this.showOnlineNotice = false;
                            }, 4000);
                        }
                    });

                    // Countdown Timer
                    const timer = setInterval(() => {
                        if (this.remainingSeconds > 0) {
                            this.remainingSeconds--;
                        } else {
                            clearInterval(timer);
                            if (!this.isSubmitting) {
                                this.showConfirmModal = false;
                                this.forceSubmit();
                            }
                        }
                    }, 1000);

                    // Inisialisasi Smart Anti-Cheat Engine
                    this.setupAntiCheatEngine();
                },

                setupAntiCheatEngine() {
                    let blurTimer = null;
                    let resizeTimer = null;

                    const sendLog = (type) => {
                        if (this.isSubmitting) return;

                        fetch(logUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                event_type: type
                            })
                        }).catch(() => {});
                    };

                    // =========================================================================
                    // 1. DETEKSI SPLIT SCREEN / TAMPILAN MENYUSUT (SOLUSI NO 2)
                    // =========================================================================
                    const checkSplitScreen = () => {
                        // Di desktop, jika lebar window browser kurang dari 65% lebar layar monitor fisik
                        const isDesktop = window.screen.width >= 1024;
                        const ratio = window.innerWidth / window.screen.width;

                        if (isDesktop && ratio < 0.65) {
                            const now = Date.now();
                            if (now - this.lastSplitLogAt > 2000) {
                                this.lastSplitLogAt = now;
                                sendLog(
                                'window_blur'); // Atau buat event_type baru seperti 'split_screen' jika didukung backend
                            }
                        }
                    };

                    // Jalankan check saat halaman pertama dimuat
                    checkSplitScreen();

                    // Jalankan check dengan debounce saat jendela di-resize / di-split
                    window.addEventListener('resize', () => {
                        if (resizeTimer) clearTimeout(resizeTimer);
                        resizeTimer = setTimeout(checkSplitScreen, 300);
                    });

                    // =========================================================================
                    // 2. DETEKSI TAB SWITCH (Pindah tab dalam 1 window)
                    // =========================================================================
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            // Batalkan pending timer window blur jika ini adalah perpindahan tab
                            if (blurTimer) {
                                clearTimeout(blurTimer);
                                blurTimer = null;
                            }

                            const now = Date.now();
                            if (now - this.lastTabLogAt > 1000) {
                                this.lastTabLogAt = now;
                                sendLog('tab_hidden'); // HANYA TAB SWITCH YANG BERTAMBAH
                            }
                        }
                    });

                    // =========================================================================
                    // 3. DETEKSI WINDOW BLUR (Pindah ke aplikasi/window lain)
                    // =========================================================================
                    window.addEventListener('blur', () => {
                        blurTimer = setTimeout(() => {
                            const now = Date.now();
                            // Jika dokumen TIDAK tersembunyi, berarti peserta pindah ke aplikasi/window lain
                            if (!document.hidden && (now - this.lastWindowLogAt > 1000)) {
                                this.lastWindowLogAt = now;
                                sendLog('window_blur'); // HANYA WINDOW BLUR YANG BERTAMBAH
                            }
                        }, 100);
                    });

                    // Reset timer saat window kembali fokus
                    window.addEventListener('focus', () => {
                        if (blurTimer) {
                            clearTimeout(blurTimer);
                            blurTimer = null;
                        }
                    });
                },

                handleKeyboard(e) {
                    // Blokir F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
                    if (e.keyCode === 123 ||
                        (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74)) ||
                        (e.ctrlKey && e.keyCode === 85)) {
                        e.preventDefault();
                    }
                },

                getCurrentSoalId() {
                    const current = this.soalMapping.find(m => m.step === this.currentStep);
                    return current ? current.soalId : null;
                },

                get progressPercentage() {
                    if (!this.totalQuestions || this.totalQuestions === 0) return 0;
                    const answeredCount = Object.keys(this.answers).filter(k => this.answers[k] !== null && this
                        .answers[k] !== undefined && this.answers[k] !== '').length;
                    return Math.round((answeredCount / this.totalQuestions) * 100);
                },

                formatTime(seconds) {
                    const sec = Math.max(0, Math.floor(seconds));
                    const m = Math.floor(sec / 60);
                    const s = sec % 60;
                    return [m, s].map(v => v < 10 ? '0' + v : v).join(':');
                },

                async selectAnswer(soalId, pilihanJawabanId) {
                    if (this.isSubmitting) return;

                    this.answers[soalId] = pilihanJawabanId;
                    this.isSaving = true;

                    try {
                        let res = await fetch(saveUrl, {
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
                        });

                        // SECURITY GUARD: Menangani Reset Attempt oleh Admin
                        if (res.status === 401 || res.status === 403 || res.status === 404) {
                            alert('Sesi ujian Anda telah di-reset atau dibatalkan oleh Administrator.');
                            window.location.href = "{{ route('peserta.dashboard') }}";
                            return;
                        }
                    } catch (error) {
                        console.error("Gagal menyimpan jawaban", error);
                    } finally {
                        setTimeout(() => {
                            this.isSaving = false;
                        }, 300);
                    }
                },

                toggleBookmark(soalId) {
                    if (!soalId || this.isSubmitting) return;
                    this.bookmarks[soalId] = !this.bookmarks[soalId];
                },

                getGridButtonClass(step, soalId) {
                    if (this.currentStep === step) return 'bg-blue-600 text-white shadow-xs';
                    if (this.bookmarks[soalId]) return 'bg-amber-500 text-white hover:bg-amber-600';
                    if (this.answers[soalId] !== null && this.answers[soalId] !== undefined && this.answers[soalId] !==
                        '') {
                        return 'bg-emerald-600 text-white hover:bg-emerald-700';
                    }
                    return 'bg-indigo-50/80 text-slate-700 hover:bg-indigo-100/90 border border-indigo-100/80';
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
