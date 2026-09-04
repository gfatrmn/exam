@extends('layouts.app')

@section('title', 'Pengaturan Sistem — Portal Seleksi PKL')
@section('header', 'Pengaturan Sistem')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="settingsPage()">

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Gagal memperbarui pengaturan. Periksa kesalahan berikut:</span>
            </div>
            <ul class="list-disc list-inside pl-5 space-y-0.5 text-rose-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" @submit="isSaving = true" class="space-y-6">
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
                    Pesan Selamat Datang <span class="text-rose-500">*</span>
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
                    @error('app_logo') <p class="text-[11px] font-semibold text-rose-500 mt-1">{{ $message }}</p> @enderror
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
                    @error('app_favicon') <p class="text-[11px] font-semibold text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- CARD KUSTOMISASI WARNA TEMA -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-6"
            x-data="{
                primary: '{{ old('primary_color', $settings['primary_color']) }}',
                fixHex(val) {
                    val = (val || '').trim();
                    return val.startsWith('#') ? val : '#' + val;
                }
            }">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-extrabold text-slate-900">Kustomisasi Tema &amp; Warna Portal</h3>
                <p class="text-xs text-slate-500 mt-0.5">Atur skema warna aksen aplikasi dan gaya sidebar.</p>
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
                    @error('primary_color') <p class="text-[11px] font-semibold text-rose-500 mt-1">{{ $message }}</p> @enderror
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
                    @error('sidebar_theme') <p class="text-[11px] font-semibold text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- BUTTON ACTIONS (RESET & SIMPAN) -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-4">
                <!-- TOMBOL BUKA MODAL RESET -->
                <button type="button" @click="resetModal = true" :disabled="isSaving || isResetting"
                    class="px-5 py-2.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition cursor-pointer flex items-center gap-2 disabled:opacity-50">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Reset ke Default
                </button>

                <!-- TOMBOL SIMPAN -->
                <button type="submit" :disabled="isSaving || isResetting"
                    class="px-6 py-2.5 rounded-xl bg-brand-primary hover:bg-brand-primary-dark text-white font-bold text-xs shadow-md shadow-brand-primary active:scale-[0.99] transition cursor-pointer flex items-center gap-2 disabled:opacity-50">
                    <template x-if="!isSaving">
                        <span>Simpan Pengaturan</span>
                    </template>
                    <template x-if="isSaving">
                        <span class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Menyimpan...
                        </span>
                    </template>
                </button>
            </div>
        </div>
    </form>

    <!-- MODAL KONFIRMASI RESET -->
    <template x-teleport="body">
        <div x-show="resetModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div @click.outside="if(!isResetting) resetModal = false" class="bg-white rounded-3xl w-full max-w-sm p-6 space-y-5 shadow-2xl border border-slate-100 my-auto text-center">
                <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>

                <div class="space-y-1">
                    <h3 class="text-base font-bold text-slate-800">Kembalikan ke Default?</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Seluruh pengaturan identitas instansi, logo, favicon, dan warna akan dikembalikan ke settingan awal pabrik.
                    </p>
                </div>

                <form id="reset-settings-form" action="{{ route('admin.settings.reset') }}" method="POST" @submit="isResetting = true">
                    @csrf
                    <div class="flex justify-center gap-2.5 pt-2">
                        <button type="button" @click="resetModal = false" :disabled="isResetting"
                            class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-600 font-semibold hover:bg-slate-200 transition text-xs cursor-pointer disabled:opacity-50">
                            Batal
                        </button>

                        <button type="submit" :disabled="isResetting"
                            class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 shadow-md shadow-rose-500/20 transition text-xs flex items-center gap-2 cursor-pointer disabled:opacity-50">
                            <template x-if="!isResetting">
                                <span>Ya, Reset Sekarang</span>
                            </template>
                            <template x-if="isResetting">
                                <span class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Mereset...
                                </span>
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('settingsPage', () => ({
            resetModal: false,
            isSaving: false,
            isResetting: false
        }));
    });
</script>
@endsection
