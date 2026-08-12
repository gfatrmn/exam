@extends('layouts.app')

@section('title', 'Akses Ujian Ditutup')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-10 max-w-md w-full text-center space-y-6">

        <!-- ICON LOCK / CLOSED -->
        <div class="w-20 h-20 bg-amber-50 text-amber-600 rounded-3xl flex items-center justify-center mx-auto shadow-inner border border-amber-100">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>

        <!-- TEKS PERINGATAN -->
        <div class="space-y-2">
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">
                Akses Ujian Sedang Ditutup
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                Gerbang pelaksanaan ujian saat ini sedang ditutup atau belum dibuka oleh Administrator. Silakan hubungi pengawas atau tunggu informasi selanjutnya.
            </p>
        </div>

        <!-- CONTAINER UJIAN INFO -->
        @if(isset($ujian))
        <div class="bg-slate-50 rounded-2xl p-4 text-xs text-left space-y-2 border border-slate-100">
            <div class="flex justify-between">
                <span class="text-slate-500">Ujian:</span>
                <span class="font-bold text-slate-800 truncate max-w-[180px]">{{ $ujian->judul }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Status Gerbang:</span>
                <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 font-bold text-[10px]">DITUTUP GLOBAL</span>
            </div>
        </div>
        @endif

        <!-- ACTION BUTTON -->
        <div class="pt-2">
            <a href="{{ route('peserta.dashboard') }}"
               class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

    </div>
</div>
@endsection
