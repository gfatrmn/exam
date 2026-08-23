@extends('layouts.app')

@section('title', 'Audit Log & Activity Tracking — Portal Seleksi PKL')
@section('header', 'Audit Log Aktivitas Admin')

@section('content')
<div x-data="{
    metadataModal: false,
    selectedLog: { action: '', description: '', user: '', ip: '', date: '', metadata: null }
}" class="space-y-6">

    <!-- HEADER CARD & FILTER BAR -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Catatan Audit &amp; Riwayat Aktivitas System</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pantau seluruh tindakan penting administrator (perubahan jadwal, reset password, ubah status nilai, dsb).</p>
        </div>

        <!-- FORM FILTER -->
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs pt-1">
            <div>
                <label class="block font-bold text-slate-600 mb-1 text-[11px]">Cari Deskripsi / Action</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="misal: reset password..."
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 focus:border-brand-primary focus:ring-1 focus:ring-brand-primary">
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1 text-[11px]">Kategori Aksi</label>
                <select name="action_category" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 bg-white focus:border-brand-primary">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" {{ $actionCategory === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1 text-[11px]">Administrator</label>
                <select name="user_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 bg-white focus:border-brand-primary">
                    <option value="">Semua Admin</option>
                    @foreach ($adminUsers as $admin)
                        <option value="{{ $admin->id }}" {{ (string) $userId === (string) $admin->id ? 'selected' : '' }}>{{ $admin->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1 text-[11px]">Tanggal Aksi</label>
                <input type="date" name="date" value="{{ $date }}"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 focus:border-brand-primary focus:ring-1 focus:ring-brand-primary">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-brand-primary text-white font-bold text-xs hover:bg-brand-primary-dark shadow-xs transition cursor-pointer">
                    Filter Logs
                </button>
                <a href="{{ route('admin.audit-logs.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 text-slate-600 font-semibold text-xs hover:bg-slate-200 transition text-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- TABLE AUDIT LOGS -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/50 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-5">Waktu &amp; Tanggal</th>
                        <th class="py-3.5 px-4">Administrator</th>
                        <th class="py-3.5 px-4">Kategori Aksi</th>
                        <th class="py-3.5 px-5">Deskripsi Aktivitas</th>
                        <th class="py-3.5 px-4 text-center">IP Address</th>
                        <th class="py-3.5 px-4 text-center">Metadata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-5 whitespace-nowrap">
                                <span class="font-bold text-slate-800 block text-xs">{{ $log->created_at ? $log->created_at->format('d M Y, H:i:s') : '-' }}</span>
                                <span class="text-[10px] text-slate-400 font-medium">{{ $log->created_at ? $log->created_at->diffForHumans() : '' }}</span>
                            </td>

                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($log->user)
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center text-xs shrink-0 uppercase">
                                            {{ substr($log->user->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-800 block text-xs">{{ $log->user->name }}</span>
                                            <span class="text-[10px] text-slate-400 block font-mono">{{ $log->user->email }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">System / System Automated</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 whitespace-nowrap">
                                @php
                                    $actionKey = strtok($log->action, '.');
                                    $badgeStyle = match ($actionKey) {
                                        'user' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'ujian' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'peserta' => 'bg-purple-50 text-purple-700 border-purple-200',
                                        'monitoring' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'hasil' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'setting' => 'bg-slate-100 text-slate-700 border-slate-200',
                                        'database' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-50 text-slate-600 border-slate-200'
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase border {{ $badgeStyle }}">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <td class="py-4 px-5">
                                <p class="text-slate-800 font-medium leading-snug">{{ $log->description }}</p>
                            </td>

                            <td class="py-4 px-4 text-center font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                {{ $log->ip_address ?? '-' }}
                            </td>

                            <td class="py-4 px-4 text-center whitespace-nowrap">
                                @if (!empty($log->metadata))
                                    <button @click="selectedLog = {
                                        action: '{{ addslashes($log->action) }}',
                                        description: '{{ addslashes($log->description) }}',
                                        user: '{{ addslashes($log->user->name ?? 'System') }}',
                                        ip: '{{ $log->ip_address ?? '-' }}',
                                        date: '{{ $log->created_at ? $log->created_at->format('d M Y, H:i:s') : '-' }}',
                                        metadata: {{ json_encode($log->metadata) }}
                                    }; metadataModal = true"
                                        type="button" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-brand-primary-light text-slate-600 hover:text-brand-primary text-[10px] font-bold transition cursor-pointer">
                                        Inspeksi Detail
                                    </button>
                                @else
                                    <span class="text-slate-300 text-[10px]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                Belum ada catatan audit log yang cocok dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="text-slate-500 font-medium">
                Menampilkan <span class="font-bold text-slate-800">{{ $logs->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $logs->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $logs->total() }}</span> entri audit
            </div>
            <div>{{ $logs->links() }}</div>
        </div>
    </div>

    <!-- MODAL INSPEKSI METADATA JSON -->
    <template x-teleport="body">
        <div x-show="metadataModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div @click.outside="metadataModal = false" class="bg-white rounded-3xl w-full max-w-lg p-6 space-y-4 shadow-2xl border border-slate-100 my-auto text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Inspeksi Rincian Metadata Audit</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5" x-text="selectedLog.action + ' • ' + selectedLog.date"></p>
                    </div>
                    <button type="button" @click="metadataModal = false" class="text-slate-400 hover:text-slate-600 p-1 text-lg font-bold leading-none">&times;</button>
                </div>

                <div class="space-y-3">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="text-[10px] font-extrabold text-slate-400 uppercase">Deskripsi Ringkas</span>
                        <p class="text-xs font-semibold text-slate-800" x-text="selectedLog.description"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Eksekutor</span>
                            <span class="text-xs font-bold text-slate-800 truncate block" x-text="selectedLog.user"></span>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-extrabold text-slate-400 uppercase block">IP Address</span>
                            <span class="text-xs font-mono font-bold text-slate-800 truncate block" x-text="selectedLog.ip"></span>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Data Metadata (JSON Payload)</span>
                        <pre class="p-3.5 rounded-2xl bg-slate-900 text-slate-200 font-mono text-[11px] overflow-x-auto leading-relaxed max-h-56" x-text="JSON.stringify(selectedLog.metadata, null, 2)"></pre>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button type="button" @click="metadataModal = false" class="px-5 py-2 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition-colors">Tutup</button>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection
