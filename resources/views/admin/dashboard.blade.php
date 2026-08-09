<x-app-layout>
    <x-slot name="title">
        Dashboard Admin — Sistem Seleksi PKL
    </x-slot>

    <x-slot name="header">
        Dashboard Monitoring
    </x-slot>

    <div class="space-y-6">

        <!-- ========================================================================= -->
        <!-- 1. STATISTIC CARDS (KPIs) -->
        <!-- ========================================================================= -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">

            <!-- Card 1: Total Peserta -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Peserta</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_peserta']) }}</h3>
                    <p class="text-[11px] text-slate-400 mt-1">Terdaftar dalam sistem</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>

            <!-- Card 2: Peserta Sedang Ujian (Active Attempt) -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between relative overflow-hidden">
                <div class="z-10">
                    <div class="flex items-center gap-2">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Sedang Ujian</p>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    </div>
                    <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['peserta_sedang_uji']) }}</h3>
                    <p class="text-[11px] text-emerald-700/80 mt-1">Peserta in-progress real-time</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 z-10">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
            </div>

            <!-- Card 3: Ujian Selesai / Submitted -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Selesai Dikerjakan</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_submitted']) }}</h3>
                    <p class="text-[11px] text-slate-400 mt-1">Attempt submitted / expired</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <!-- Card 4: Rata-Rata Nilai & Pass Rate -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Rata-Rata Nilai</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['rata_rata_nilai'] }}</h3>
                    <p class="text-[11px] text-indigo-600 font-medium mt-1">Pass Rate: {{ $graduationStats['persentase_lulus'] }}%</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 border border-purple-100 flex items-center justify-center text-purple-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
            </div>

        </div>

        <!-- ========================================================================= -->
        <!-- 2. MAIN DASHBOARD CONTENT (2 COLUMN GRID) -->
        <!-- ========================================================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- LEFT COLUMN (2 Cols): Jadwal Ujian Aktif -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-800">Ujian Berlangsung / Aktif</h2>
                            <p class="text-xs text-slate-500">Daftar sesi ujian yang sedang dipublikasikan</p>
                        </div>
                        <a href="{{ route('admin.ujian.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Lihat Semua →</a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($activeExams as $exam)
                            <div class="p-6 hover:bg-slate-50/50 transition-colors">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                                Active
                                            </span>
                                            <span class="text-xs text-slate-400">Durasi: {{ $exam->durasi_menit }} Menit</span>
                                        </div>
                                        <h3 class="font-bold text-slate-800 text-base mt-1.5">{{ $exam->judul }}</h3>
                                        <p class="text-xs text-slate-500 mt-1">Passing Grade: <span class="font-semibold text-slate-700">{{ $exam->passing_grade }}</span></p>
                                    </div>

                                    <a href="{{ route('admin.monitoring.index', ['ujian_id' => $exam->id]) }}" class="px-3.5 py-2 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 text-xs font-semibold hover:bg-indigo-100 transition-colors shrink-0 flex items-center gap-1.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Monitor
                                    </a>
                                </div>

                                <!-- Progress Bar Peserta -->
                                <div class="mt-4">
                                    <div class="flex justify-between text-xs text-slate-500 mb-1.5 font-medium">
                                        <span>Progres Peserta ({{ $exam->total_completed }} / {{ $exam->total_assigned }} Selesai)</span>
                                        <span>{{ $exam->total_assigned > 0 ? round(($exam->total_completed / $exam->total_assigned) * 100) : 0 }}%</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden flex">
                                        @php
                                            $pCompleted = $exam->total_assigned > 0 ? ($exam->total_completed / $exam->total_assigned) * 100 : 0;
                                            $pProgress = $exam->total_assigned > 0 ? ($exam->total_in_progress / $exam->total_assigned) * 100 : 0;
                                        @endphp
                                        <div style="width: {{ $pCompleted }}%" class="bg-indigo-600 h-full" title="Selesai"></div>
                                        <div style="width: {{ $pProgress }}%" class="bg-emerald-400 h-full animate-pulse" title="Sedang Mengerjakan"></div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center">
                                <p class="text-sm text-slate-500">Belum ada jadwal ujian yang dipublikasikan/aktif.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN (1 Col): Monitoring Pelanggaran Real-time -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-800">Aktivitas & Anti-Cheat</h2>
                            <p class="text-xs text-slate-500">Peringatan indikasi kecurangan aktif</p>
                        </div>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping" title="Live Polling"></span>
                    </div>

                    <div class="space-y-3">
                        @forelse($recentAttempts as $attempt)
                            @php
                                $totalViolations = $attempt->fullscreen_exit_count + $attempt->tab_switch_count + $attempt->window_blur_count;
                                $hasHighViolation = $totalViolations >= 3;
                            @endphp
                            <div class="p-3 rounded-xl border {{ $hasHighViolation ? 'border-amber-200 bg-amber-50/50' : 'border-slate-100 bg-slate-50/50' }} flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $attempt->peserta->nama_lengkap }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $attempt->peserta->nomor_peserta }} • {{ $attempt->ujian->judul }}</p>

                                    <!-- Detail Counter Event -->
                                    <div class="flex items-center gap-2 mt-2 text-[10px] font-semibold">
                                        <span class="px-1.5 py-0.5 rounded {{ $attempt->fullscreen_exit_count > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600' }}">
                                            FS Exit: {{ $attempt->fullscreen_exit_count }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded {{ $attempt->tab_switch_count > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600' }}">
                                            Tab Switch: {{ $attempt->tab_switch_count }}
                                        </span>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="text-[10px] text-slate-400 block">{{ $attempt->last_activity_at ? $attempt->last_activity_at->diffForHumans() : '-' }}</span>
                                    @if($hasHighViolation)
                                        <span class="inline-block text-[10px] font-bold text-amber-600 mt-1">⚠ Mencurigakan</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 text-xs">
                                Tidak ada aktivitas ujian saat ini.
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 text-center">
                        <a href="{{ route('admin.monitoring.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Buka Panel Monitoring Detail →</a>
                    </div>
                </div>
            </div>

        </div>

    </div>
</x-app-layout>
