@extends('layouts.app')

@section('title', 'Detail Jawaban Peserta — Admin')
@section('header', 'Detail Lembar Jawaban Peserta')

@section('content')
<div class="max-w-4xl mx-auto space-y-4 text-xs">

    <!-- NAVIGASI KEMBALI -->
    <div>
        <a href="{{ route('admin.hasil.index', ['ujian_id' => $attempt->ujian_id]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Rekapitulasi Hasil
        </a>
    </div>

    <!-- CARD STATISTIK PESERTA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Identitas Peserta</span>
            <p class="text-sm font-bold text-slate-800">{{ $attempt->user->name ?? 'Peserta' }}</p>
            <p class="text-slate-500 font-mono text-[11px]">{{ $attempt->user->nomor_peserta }} • {{ $attempt->user->instansi }}</p>
        </div>

        <div class="space-y-1 border-t sm:border-t-0 sm:border-l border-slate-100 pt-3 sm:pt-0 sm:pl-4">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Paket Ujian</span>
            <p class="text-xs font-bold text-slate-800">{{ $attempt->ujian->judul }}</p>
            <p class="text-slate-500 text-[11px]">Durasi: {{ $attempt->ujian->durasi_menit }} Menit</p>
        </div>

        <div class="space-y-1 border-t sm:border-t-0 sm:border-l border-slate-100 pt-3 sm:pt-0 sm:pl-4 flex flex-col justify-center">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Nilai Akhir & Status</span>
            <div class="flex items-center gap-2">
                <span class="text-xl font-black text-indigo-600">{{ number_format($attempt->nilai_akhir, 1) }}%</span>
                @if ($attempt->nilai_akhir >= $attempt->ujian->passing_grade)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        LULUS
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                        TIDAK LULUS
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- LIST ITEM JAWABAN PESERTA -->
    <div class="space-y-3">
        <h3 class="font-bold text-slate-800 text-sm">Lembar Evaluasi Soal</h3>

        @foreach ($attempt->jawabanDetails as $index => $detail)
            @php
                $soal = $detail->soal;
                $isCorrect = $detail->is_correct;
                $userAnswer = strtoupper($detail->jawaban_user);
                $keyAnswer = strtoupper($soal->kunci_jawaban);
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <span class="font-bold text-slate-500 text-xs">Soal No. {{ $index + 1 }}</span>
                    <div>
                        @if ($userAnswer === '')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Tidak Dijawab</span>
                        @elseif ($isCorrect)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Benar</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">✕ Salah</span>
                        @endif
                    </div>
                </div>

                <p class="text-slate-800 font-medium leading-relaxed">{{ $soal->pertanyaan }}</p>

                <!-- Pilihan Opsi A-E -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                    @foreach (['a' => $soal->opsi_a, 'b' => $soal->opsi_b, 'c' => $soal->opsi_c, 'd' => $soal->opsi_d, 'e' => $soal->opsi_e] as $key => $val)
                        @if ($val)
                            @php
                                $optKey = strtoupper($key);
                                $isUserChoice = $userAnswer === $optKey;
                                $isKey = $keyAnswer === $optKey;

                                $bgClass = 'bg-slate-50 border-slate-200 text-slate-700';
                                if ($isKey) {
                                    $bgClass = 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold';
                                } elseif ($isUserChoice && !$isCorrect) {
                                    $bgClass = 'bg-rose-50 border-rose-300 text-rose-900 font-bold';
                                }
                            @endphp
                            <div class="p-2.5 rounded-xl border {{ $bgClass }} flex items-start gap-2">
                                <span class="font-mono font-bold">{{ $optKey }}.</span>
                                <span class="flex-1">{{ $val }}</span>
                                @if ($isUserChoice)
                                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-white border border-slate-200 uppercase">Jawaban Peserta</span>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

</div>
@endsection
