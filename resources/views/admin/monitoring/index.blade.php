@extends('layouts.app')

@section('title', 'Monitoring Real-time — Admin')
@section('header', 'Monitoring Ujian Real-time')

@section('content')
<div x-data="monitoringApp()" x-init="initMonitoring()" class="space-y-6">

    <!-- TOP BAR: SELECTOR & LIVE BADGE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">

        <!-- BLOK KIRI: IKON MONITOR + TEKS JUDUL & DESKRIPSI -->
        <div class="flex items-start gap-3">
            <svg class="w-9 h-10 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <div class="space-y-0.5">
                <h2 class="text-base font-bold text-slate-800 tracking-tight flex items-center gap-2 leading-snug">
                    Real-Time Exam Monitoring
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-100 uppercase">Live Engine</span>
                </h2>
                <p class="text-xs text-slate-500 leading-normal">Pantau status pengerjaan, koneksi, dan indikator kecurangan peserta secara langsung.</p>
            </div>
        </div>

        <!-- BLOK KANAN: SELECTOR UJIAN & LIVE BADGE -->
        <div class="flex items-center gap-3 w-full sm:w-auto shrink-0">
            <select x-model="selectedUjianId" @change="onUjianChange()" class="w-full sm:w-64 py-2 px-3 text-xs rounded-full border-slate-200/80 font-bold text-slate-700 focus:ring-2 focus:ring-indigo-500/20 bg-slate-50/50 cursor-pointer">
                @foreach ($ujians as $uj)
                    <option value="{{ $uj->id }}">{{ $uj->judul }}</option>
                @endforeach
            </select>

            <div class="px-3.5 py-2 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[11px] font-bold flex items-center gap-2 shrink-0">
                <span class="relative flex h-2 w-2">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span>Live <span x-text="lastUpdated" class="font-mono"></span></span>
            </div>
        </div>
    </div>

    <!-- STATS SUMMARY CARDS CONTAINER (2 BARIS x 3 CARD SEJAJAR) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">

        <!-- BARIS 1 / CARD 1: TOTAL PESERTA -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-600 shrink-0 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <div class="space-y-0.5 overflow-hidden">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Total Peserta</span>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-black text-slate-800" x-text="summary.total_assigned || 0"></p>
                    <span class="text-xs font-bold text-slate-500 uppercase">Peserta</span>
                </div>
            </div>
        </div>

        <!-- BARIS 1 / CARD 2: MENGERJAKAN -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 shrink-0 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div class="space-y-0.5 overflow-hidden">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Mengerjakan</span>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-black text-indigo-600" x-text="summary.in_progress || 0"></p>
                    <span class="text-xs font-bold text-slate-500 uppercase">Peserta</span>
                </div>
            </div>
        </div>

        <!-- BARIS 1 / CARD 3: SUDAH SUBMIT -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 shrink-0 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="space-y-0.5 overflow-hidden">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Sudah Submit</span>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-black text-emerald-600" x-text="summary.submitted || 0"></p>
                    <span class="text-xs font-bold text-slate-500 uppercase">Peserta</span>
                </div>
            </div>
        </div>

        <!-- BARIS 2 / CARD 1: BELUM LOGIN -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-500 shrink-0 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div class="space-y-0.5 overflow-hidden">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Belum Login</span>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-black text-slate-600" x-text="summary.assigned || 0"></p>
                    <span class="text-xs font-bold text-slate-500 uppercase">Peserta</span>
                </div>
            </div>
        </div>

        <!-- BARIS 2 / CARD 2: WAKTU HABIS -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 shrink-0 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="space-y-0.5 overflow-hidden">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Waktu Habis</span>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-black text-amber-600" x-text="summary.expired || 0"></p>
                    <span class="text-xs font-bold text-slate-500 uppercase">Peserta</span>
                </div>
            </div>
        </div>

        <!-- BARIS 2 / CARD 3: INDIKASI CURANG -->
        <div class="bg-white rounded-2xl p-4 border border-rose-200/80 shadow-sm hover:shadow-md transition-all flex items-center gap-3 bg-rose-50/20">
            <div class="w-10 h-10 rounded-2xl bg-rose-100/80 text-rose-600 shrink-0 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div class="space-y-0.5 overflow-hidden">
                <span class="text-[10px] font-bold text-rose-600 uppercase tracking-wider block truncate">Indikasi Curang</span>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-black text-rose-600" x-text="summary.high_violation || 0"></p>
                    <span class="text-xs font-bold text-rose-700 uppercase">Peserta</span>
                </div>
            </div>
        </div>

    </div>

    <!-- TABEL MONITORING PESERTA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden text-xs">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                    Daftar Aktivitas Peserta
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Real-time polling engine terhubung secara otomatis</p>
            </div>
            <span class="text-[11px] font-semibold text-slate-400 bg-slate-50 px-3 py-1 rounded-full border border-slate-100">Interval Polling: 5s</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Peserta</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Progress Jawaban</th>
                        <th class="py-3.5 px-4 text-center">Fullscreen Exit</th>
                        <th class="py-3.5 px-4 text-center">Tab Switch</th>
                        <th class="py-3.5 px-4 text-center">Window Blur</th>
                        <th class="py-3.5 px-4 text-center">Aktivitas Terakhir</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="item in participants" :key="item.attempt_id">
                        <tr class="hover:bg-slate-50/80 transition-colors" :class="{'bg-rose-50/30': item.total_violations >= 3}">
                            <!-- Peserta Info -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800" x-text="item.nama_peserta"></p>
                                <p class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="item.nomor_peserta + ' • IP: ' + item.ip_address"></p>
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-[10px] font-extrabold border"
                                      :class="{
                                          'bg-indigo-50 text-indigo-700 border-indigo-200': item.status === 'in_progress',
                                          'bg-emerald-50 text-emerald-700 border-emerald-200': item.status === 'submitted',
                                          'bg-slate-100 text-slate-600 border-slate-200': item.status === 'assigned',
                                          'bg-rose-50 text-rose-700 border-rose-200': item.status === 'expired',
                                          'bg-amber-50 text-amber-700 border-amber-200': item.status === 'cancelled'
                                      }" x-text="item.status.toUpperCase()"></span>
                            </td>

                            <!-- Progress Bar -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="w-28 bg-slate-100 rounded-full h-2 mx-auto overflow-hidden border border-slate-200/60 p-0.5">
                                    <div class="bg-indigo-600 h-full rounded-full transition-all" :style="'width: ' + item.progress_percent + '%'"></div>
                                </div>
                                <span class="text-[10px] text-slate-500 font-semibold mt-1 block" x-text="item.jumlah_dijawab + ' / ' + item.total_soal + ' Soal (' + item.progress_percent + '%)'"></span>
                            </td>

                            <!-- Violations -->
                            <td class="py-3.5 px-4 text-center font-bold text-xs" :class="item.fullscreen_exit_count > 0 ? 'text-rose-600' : 'text-slate-300'" x-text="item.fullscreen_exit_count"></td>
                            <td class="py-3.5 px-4 text-center font-bold text-xs" :class="item.tab_switch_count > 0 ? 'text-rose-600' : 'text-slate-300'" x-text="item.tab_switch_count"></td>
                            <td class="py-3.5 px-4 text-center font-bold text-xs" :class="item.window_blur_count > 0 ? 'text-rose-600' : 'text-slate-300'" x-text="item.window_blur_count"></td>

                            <!-- Last Activity -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-[11px]" :class="item.is_online ? 'text-emerald-600' : 'text-slate-400'">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="item.is_online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-300'"></span>
                                    <span x-text="item.last_activity"></span>
                                </span>
                            </td>

                            <!-- Aksi Admin -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button @click="openExtModal(item)" type="button" class="px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-600 font-bold hover:bg-indigo-600 hover:text-white transition-all cursor-pointer" title="+ Waktu">
                                        + Waktu
                                    </button>
                                    <button @click="openResetModal(item)" type="button" class="px-3 py-1.5 rounded-full bg-rose-50 text-rose-600 font-bold hover:bg-rose-600 hover:text-white transition-all cursor-pointer" title="Reset Attempt">
                                        Reset
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-if="participants.length === 0">
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">Belum ada peserta terdaftar untuk ujian ini.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL RESET ATTEMPT -->
    <template x-teleport="body">
        <div x-show="resetModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-cloak>
            <div @click.outside="resetModal = false" class="bg-white rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl border border-slate-100">
                <h3 class="text-base font-bold text-slate-800">Reset Attempt Peserta</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Anda akan mereset ujian untuk <span class="font-bold text-slate-800" x-text="targetItem.nama_peserta"></span>. Attempt lama akan dibatalkan dan peserta dapat login ulang.
                </p>

                <div class="space-y-1.5">
                    <label class="block font-bold text-slate-700 text-xs">Alasan Reset Attempt <span class="text-rose-500">* (Wajib Audit)</span></label>
                    <textarea x-model="resetAlasan" placeholder="misal: Listrik padam / laptop peserta crash saat ujian" rows="3" class="w-full text-xs rounded-2xl border-slate-200 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="resetModal = false" class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="button" @click="submitReset()" :disabled="!resetAlasan.trim()" class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-bold text-xs shadow-md shadow-rose-500/20 disabled:opacity-50 cursor-pointer">Proses Reset</button>
                </div>
            </div>
        </div>
    </template>

    <!-- MODAL PERPANJANG WAKTU -->
    <template x-teleport="body">
        <div x-show="extModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-cloak>
            <div @click.outside="extModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 space-y-4 shadow-2xl border border-slate-100">
                <h3 class="text-base font-bold text-slate-800">Tambah Waktu Ujian</h3>
                <p class="text-xs text-slate-500">Berikan tambahan waktu untuk <span class="font-bold text-slate-800" x-text="targetItem.nama_peserta"></span>.</p>

                <div class="space-y-1.5">
                    <label class="block font-bold text-slate-700 text-xs">Tambahan Menit</label>
                    <input type="number" min="1" max="120" x-model="extMenit" class="w-full text-xs rounded-2xl border-slate-200 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="extModal = false" class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="button" @click="submitExt()" class="px-5 py-2.5 rounded-full bg-indigo-600 text-white font-bold text-xs shadow-md shadow-indigo-500/20 cursor-pointer">Tambah Waktu</button>
                </div>
            </div>
        </div>
    </template>
</div>

<!-- ALPINE MONITORING ENGINE SCRIPT -->
<script>
    function monitoringApp() {
        return {
            selectedUjianId: '{{ $selectedUjianId }}',
            participants: [],
            summary: {
                total_assigned: 0,
                in_progress: 0,
                submitted: 0,
                assigned: 0,
                expired: 0,
                cancelled: 0,
                high_violation: 0
            },
            lastUpdated: '',
            pollingInterval: null,

            resetModal: false,
            extModal: false,
            targetItem: {},
            resetAlasan: '',
            extMenit: 15,

            initMonitoring() {
                this.fetchData();
                this.startPolling();
            },

            startPolling() {
                if (this.pollingInterval) clearInterval(this.pollingInterval);
                this.pollingInterval = setInterval(() => {
                    this.fetchData();
                }, 5000);
            },

            onUjianChange() {
                this.fetchData();
                this.startPolling();
            },

            async fetchData() {
                if (!this.selectedUjianId) return;

                try {
                    let res = await fetch(`{{ route("admin.monitoring.data") }}?ujian_id=${this.selectedUjianId}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (res.ok) {
                        let json = await res.json();
                        this.participants = json.data || [];
                        this.summary = json.summary || this.summary;
                        this.lastUpdated = json.time || '';
                    }
                } catch (e) {
                    console.error('Polling error:', e);
                }
            },

            openResetModal(item) {
                this.targetItem = item;
                this.resetAlasan = '';
                this.resetModal = true;
            },

            async submitReset() {
                try {
                    let token = document.querySelector('meta[name="csrf-token"]')?.content;
                    let res = await fetch(`{{ url("admin/monitoring/attempt") }}/${this.targetItem.attempt_id}/reset`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ alasan: this.resetAlasan })
                    });
                    let json = await res.json();
                    if (json.success) {
                        alert(json.message);
                        this.resetModal = false;
                        this.fetchData();
                    }
                } catch (e) {
                    alert('Gagal mereset attempt.');
                }
            },

            openExtModal(item) {
                this.targetItem = item;
                this.extMenit = 15;
                this.extModal = true;
            },

            async submitExt() {
                try {
                    let token = document.querySelector('meta[name="csrf-token"]')?.content;
                    let res = await fetch(`{{ url("admin/monitoring/attempt") }}/${this.targetItem.attempt_id}/extend-time`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ tambahan_menit: this.extMenit })
                    });
                    let json = await res.json();
                    if (json.success) {
                        alert(json.message);
                        this.extModal = false;
                        this.fetchData();
                    }
                } catch (e) {
                    alert('Gagal menambah waktu.');
                }
            }
        }
    }
</script>
@endsection
