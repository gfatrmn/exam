@extends('layouts.app')

@section('title', 'Pengaturan Sistem — Portal Seleksi PKL')
@section('header', 'Pengaturan Sistem')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- CARD IDENTITAS & BRANDING -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-extrabold text-slate-900">Identitas Portal &amp; Branding</h3>
                <p class="text-xs text-slate-500 mt-0.5">Kelola identitas instansi, logo, favicon, dan teks sambutan portal.</p>
            </div>

            <div class="space-y-1.5">
                <label for="app_name" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                    Nama Instansi / Perusahaan <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="app_name" id="app_name"
                    value="{{ old('app_name', $settings['app_name']) }}" required
                    class="w-full px-4 py-2.5 text-xs rounded-xl border border-slate-200 text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-xs">
                @error('app_name') <p class="text-[11px] font-semibold text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label for="welcome_message" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                    Pesan Selamat Datang (Banner Dashboard) <span class="text-rose-500">*</span>
                </label>
                <textarea name="welcome_message" id="welcome_message" rows="3" required
                    class="w-full px-4 py-2.5 text-xs rounded-xl border border-slate-200 text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-xs">{{ old('welcome_message', $settings['welcome_message']) }}</textarea>
                @error('welcome_message') <p class="text-[11px] font-semibold text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
                <!-- UPLOAD LOGO -->
                <div class="space-y-2" x-data="{ logoPreview: null }">
                    <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">Logo Portal</label>
                    <div class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" class="w-full h-full object-contain p-1">
                            </template>
                            <template x-if="!logoPreview">
                                @if ($settings['app_logo'] && Storage::disk('public')->exists($settings['app_logo']))
                                    <img src="{{ Storage::url($settings['app_logo']) }}" class="w-full h-full object-contain p-1">
                                @else
                                    <span class="text-[10px] font-bold text-slate-400">NO LOGO</span>
                                @endif
                            </template>
                        </div>
                        <input type="file" name="app_logo" accept="image/png,image/jpeg,image/webp"
                            @change="logoPreview = URL.createObjectURL($event.target.files[0])"
                            class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition cursor-pointer">
                    </div>
                </div>

                <!-- UPLOAD FAVICON -->
                <div class="space-y-2" x-data="{ faviconPreview: null }">
                    <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">Favicon Portal</label>
                    <div class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="faviconPreview">
                                <img :src="faviconPreview" class="w-full h-full object-contain p-2">
                            </template>
                            <template x-if="!faviconPreview">
                                @if ($settings['app_favicon'] && Storage::disk('public')->exists($settings['app_favicon']))
                                    <img src="{{ Storage::url($settings['app_favicon']) }}" class="w-full h-full object-contain p-2">
                                @else
                                    <span class="text-[9px] font-bold text-slate-400">NO ICO</span>
                                @endif
                            </template>
                        </div>
                        <input type="file" name="app_favicon" accept="image/png,image/x-icon"
                            @change="faviconPreview = URL.createObjectURL($event.target.files[0])"
                            class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition cursor-pointer">
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD KUSTOMISASI WARNA TEMA -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-6"
            x-data="{
                primary: '{{ old('primary_color', $settings['primary_color']) }}',
                fromColor: '{{ old('hero_gradient_from', $settings['hero_gradient_from']) }}',
                toColor: '{{ old('hero_gradient_to', $settings['hero_gradient_to']) }}',
                fixHex(val) {
                    val = (val || '').trim();
                    return val.startsWith('#') ? val : '#' + val;
                }
            }">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-extrabold text-slate-900">Kustomisasi Tema &amp; Warna Portal</h3>
                <p class="text-xs text-slate-500 mt-0.5">Atur skema warna aksen aplikasi dan gaya tampilan banner.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- WARNA UTAMA -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                        Warna Akses Utama (Primary Color)
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="color" :value="fixHex(primary)" @input="primary = $event.target.value"
                            class="w-10 h-10 rounded-xl border border-slate-200 cursor-pointer shrink-0">
                        <input type="text" x-model="primary" @blur="primary = fixHex(primary)" name="primary_color"
                            class="w-full px-4 py-2.5 text-xs font-mono uppercase rounded-xl border border-slate-200 text-slate-800">
                    </div>
                </div>

                <!-- TEMA SIDEBAR -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                        Tema Sidebar Admin
                    </label>
                    <select name="sidebar_theme" class="w-full px-4 py-2.5 text-xs rounded-xl border border-slate-200 text-slate-800 bg-white">
                        <option value="dark" {{ old('sidebar_theme', $settings['sidebar_theme']) === 'dark' ? 'selected' : '' }}>Dark Mode (Gelap)</option>
                        <option value="light" {{ old('sidebar_theme', $settings['sidebar_theme']) === 'light' ? 'selected' : '' }}>Light Mode (Terang)</option>
                    </select>
                </div>

                <!-- BANNER GRADIENT MULAI -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                        Warna Gradient Banner (Mulai)
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="color" :value="fixHex(fromColor)" @input="fromColor = $event.target.value"
                            class="w-10 h-10 rounded-xl border border-slate-200 cursor-pointer shrink-0">
                        <input type="text" x-model="fromColor" @blur="fromColor = fixHex(fromColor)" name="hero_gradient_from"
                            class="w-full px-4 py-2.5 text-xs font-mono uppercase rounded-xl border border-slate-200 text-slate-800">
                    </div>
                </div>

                <!-- BANNER GRADIENT SELESAI -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                        Warna Gradient Banner (Selesai)
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="color" :value="fixHex(toColor)" @input="toColor = $event.target.value"
                            class="w-10 h-10 rounded-xl border border-slate-200 cursor-pointer shrink-0">
                        <input type="text" x-model="toColor" @blur="toColor = fixHex(toColor)" name="hero_gradient_to"
                            class="w-full px-4 py-2.5 text-xs font-mono uppercase rounded-xl border border-slate-200 text-slate-800">
                    </div>
                </div>
            </div>

            <!-- LIVE PREVIEW BANNER -->
            <div class="space-y-1.5 pt-2">
                <span class="block text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">Live Preview Banner Hero</span>
                <div class="p-5 rounded-2xl text-white shadow-sm flex items-center justify-between transition-all duration-200"
                    :style="`background: linear-gradient(to right, ${fixHex(fromColor)}, ${fixHex(toColor)})`">
                    <div class="space-y-1">
                        <h4 class="text-sm font-black">Pratinjau Banner Hero</h4>
                        <p class="text-[11px] opacity-80">Gaya warna gabungan yang akan tampil pada dashboard.</p>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center font-bold text-xs">P</div>
                </div>
            </div>

            <!-- BUTTON ACTIONS (RESET & SIMPAN) -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-4">
                <!-- TOMBOL RESET KE DEFAULT -->
                <button type="button"
                    onclick="if(confirm('Apakah Anda yakin ingin mengembalikan seluruh pengaturan identitas, logo, dan warna ke default pabrik?')) { document.getElementById('reset-settings-form').submit(); }"
                    class="px-5 py-2.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition cursor-pointer flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Reset ke Default
                </button>

                <!-- TOMBOL SIMPAN -->
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-brand-primary hover:bg-brand-primary-dark text-white font-bold text-xs shadow-md shadow-brand-primary active:scale-[0.99] transition cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </div>
    </form>

    <!-- FORM TERPISAH UNTUK RESET -->
    <form id="reset-settings-form" action="{{ route('admin.settings.reset') }}" method="POST" class="hidden">
        @csrf
    </form>
</div>
@endsection
