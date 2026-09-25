@extends('layouts.app')

@section('title', 'Detail Jawaban Peserta — Admin')
@section('header', 'Detail Lembar Jawaban Peserta')

@section('content')
<div class="max-w-4xl mx-auto space-y-4 text-xs">

    @php
        $ujianPeserta = $attempt->ujianPeserta;
        $peserta = $ujianPeserta->peserta ?? null;
        $ujian = $ujianPeserta->ujian ?? null;
        $daftarEvaluasi = $evaluasiSoals ?? $ujianPeserta->jawabans ?? collect();
    @endphp

    <!-- HEADER & ACTION BAR -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <a href="{{ route('admin.hasil.index', ['ujian_id' => $ujian->id ?? '']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Rekapitulasi Hasil
        </a>

        @if(isset($riwayatUjianPeserta) && $riwayatUjianPeserta->count() > 1)
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <span class="text-slate-500 font-semibold text-[11px] shrink-0">Pilih Modul Ujian:</span>
                <form method="GET" action="{{ route('admin.hasil.show', $attempt->id) }}" class="w-full sm:w-64">
                    <select name="hasil_id" onchange="this.form.submit()" class="w-full py-1.5 px-3 rounded-xl border-slate-200 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500/20 shadow-2xs">
                        @foreach ($riwayatUjianPeserta as $riwayat)
                            <option value="{{ $riwayat->id }}" {{ $riwayat->id == $attempt->id ? 'selected' : '' }}>
                                {{ $riwayat->ujianPeserta->ujian->judul ?? 'Ujian' }} (Nilai: {{ number_format($riwayat->nilai, 1) }})
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif
    </div>

    <!-- CARD STATISTIK PESERTA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Identitas Peserta</span>
            <p class="text-sm font-bold text-slate-800">{{ $peserta->nama_lengkap ?? 'Peserta' }}</p>
            <p class="text-slate-500 font-mono text-[11px]">{{ $peserta->nomor_peserta ?? '-' }} • {{ $peserta->asal_instansi ?? 'Umum' }}</p>
        </div>

        <div class="space-y-1 border-t sm:border-t-0 sm:border-l border-slate-100 pt-3 sm:pt-0 sm:pl-4">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Paket Ujian Dipilih</span>
            <p class="text-xs font-bold text-slate-800">{{ $ujian->judul ?? '-' }}</p>
            <p class="text-slate-500 text-[11px]">Durasi Ujian: {{ $ujian->durasi_menit ?? 0 }} Menit</p>
        </div>

        <div class="space-y-1 border-t sm:border-t-0 sm:border-l border-slate-100 pt-3 sm:pt-0 sm:pl-4 flex flex-col justify-center">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Nilai Akhir & Status</span>
            <div class="flex items-center gap-2">
                <span class="text-xl font-black text-indigo-600">{{ number_format($attempt->nilai ?? 0, 1) }}%</span>
                @if (strtolower($attempt->status ?? '') === 'lulus')
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        ✓ LULUS
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                        ✕ TIDAK LULUS
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- LIST ITEM JAWABAN PESERTA -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">Lembar Evaluasi Soal</h3>
            <span class="text-[11px] font-medium text-slate-500">
                Benar: <strong class="text-emerald-600 font-mono">{{ $attempt->jumlah_benar }}</strong> |
                Salah: <strong class="text-rose-600 font-mono">{{ $attempt->jumlah_salah }}</strong> |
                Kosong: <strong class="text-slate-400 font-mono">{{ $attempt->jumlah_kosong }}</strong>
            </span>
        </div>

        @forelse ($daftarEvaluasi as $index => $item)
            @php
                $soal = data_get($item, 'soal');
                $nomorSoal = data_get($item, 'nomor_soal', $index + 1);
                $pilihanJawabanPesertaId = data_get($item, 'pilihan_jawaban_id');
                $isCorrect = (bool) data_get($item, 'is_correct', false);
                $isAnswered = (bool) data_get($item, 'is_answered', !is_null($pilihanJawabanPesertaId));
                $opsiPilihan = data_get($item, 'opsi_pilihan', $soal?->pilihanJawabans ?? collect());
            @endphp

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <span class="font-bold text-slate-500 text-xs">Soal No. {{ $nomorSoal }}</span>
                    <div>
                        @if (!$isAnswered)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Tidak Dijawab</span>
                        @elseif ($isCorrect)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Benar</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">✕ Salah</span>
                        @endif
                    </div>
                </div>

                <p class="text-slate-800 font-medium leading-relaxed">{{ $soal->pertanyaan ?? 'Pertanyaan tidak ditemukan.' }}</p>

                @if (!empty($soal?->gambar))
                    <div class="mt-2">
                        <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal" class="max-h-60 rounded-xl border border-slate-200 object-contain">
                    </div>
                @endif

                <!-- PILIHAN OPSI A-E -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                    @foreach ($opsiPilihan as $optIndex => $pilihan)
                        @php
                            $optLabel = chr(65 + $optIndex);
                            $isUserChoice = ($pilihan->id == $pilihanJawabanPesertaId);
                            $isKey = (bool) $pilihan->is_jawaban_benar;

                            $bgClass = 'bg-slate-50 border-slate-200 text-slate-700';

                            if ($isKey) {
                                $bgClass = 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold';
                            } elseif ($isUserChoice && !$isCorrect) {
                                $bgClass = 'bg-rose-50 border-rose-300 text-rose-900 font-bold';
                            }
                        @endphp

                        <div class="p-2.5 rounded-xl border {{ $bgClass }} flex items-start gap-2 transition-colors">
                            <span class="font-mono font-bold">{{ $optLabel }}.</span>
                            <span class="flex-1">{{ $pilihan->teks_pilihan }}</span>

                            @if ($isUserChoice)
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-white/90 border border-slate-200 uppercase shrink-0 shadow-2xs">Jawaban Peserta</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="p-8 text-center bg-white rounded-2xl border border-slate-200/80 text-slate-400">
                Belum ada rincian lembar evaluasi soal yang tersimpan untuk peserta ini.
            </div>
        @endforelse
    </div>

</div>
@endsection
