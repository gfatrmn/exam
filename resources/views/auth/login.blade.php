<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login Universal — Portal Seleksi PKL</title>

    <!-- Tailwind CSS & Alpine.js -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @php
        $primaryColor = \App\Models\SystemSetting::get('primary_color', '#4f46e5');
        $fixHex = fn($hex) => str_starts_with(trim($hex ?? ''), '#') ? trim($hex) : '#' . trim($hex);
        $primaryColor = $fixHex($primaryColor);
    @endphp
    <style>
        :root { --brand-primary: {{ $primaryColor }}; }
        ::selection { background-color: var(--brand-primary) !important; color: #ffffff !important; }
        ::-moz-selection { background-color: var(--brand-primary) !important; color: #ffffff !important; }
        .bg-brand-primary { background-color: var(--brand-primary) !important; }
        .text-brand-primary { color: var(--brand-primary) !important; }
        .hover\:bg-brand-primary-dark:hover { background-color: color-mix(in srgb, var(--brand-primary) 80%, #000) !important; }
        .bg-brand-primary-light { background-color: color-mix(in srgb, var(--brand-primary) 10%, #fff) !important; }
        .shadow-brand-primary { box-shadow: 0 4px 6px -1px color-mix(in srgb, var(--brand-primary) 30%, transparent) !important; }

        .btn-primary {
            background-color: var(--brand-primary) !important;
            color: #ffffff !important;
            transition: all 0.2s ease-in-out;
        }
        .btn-primary:hover {
            background-color: color-mix(in srgb, var(--brand-primary) 85%, #000) !important;
        }
    </style>
</head>
<body class="bg-white font-sans antialiased text-slate-800">

<div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-2" x-data="{ loading: false }">

    <!-- ========================================== -->
    <!-- SECTION KIRI: FORM LOGIN (RESPONSIVE)      -->
    <!-- ========================================== -->
    <div class="flex flex-col justify-center sm:justify-between p-5 sm:p-10 lg:p-16 xl:p-24 bg-white min-h-screen z-10 border-r border-slate-100">

        <!-- HEADER PORTAL -->
        <div class="space-y-2 sm:space-y-3 pt-2 sm:pt-0">
            <div class="inline-flex items-center gap-2.5">
                <div class="p-2 sm:p-2.5 rounded-xl sm:rounded-2xl bg-brand-primary text-white shadow-md shadow-brand-primary shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                </div>
                <span class="text-[11px] sm:text-xs font-extrabold text-brand-primary tracking-wider uppercase">Portal Seleksi PKL</span>
            </div>

            <div class="space-y-1 pt-1 sm:pt-2">
                <h1 class="text-2xl sm:text-4xl font-black text-slate-900 tracking-tight">Selamat Datang</h1>
                <p class="text-xs sm:text-sm text-slate-500 font-medium">Masuk menggunakan Akun Administrator atau Peserta Ujian.</p>
            </div>
        </div>

        <!-- FORM CONTENT CONTAINER -->
        <div class="my-6 sm:my-auto py-2 sm:py-8 max-w-md w-full mx-auto lg:mx-0 space-y-4 sm:space-y-5">

            <!-- ALERT ERROR -->
            @if ($errors->any())
                <div class="p-3.5 sm:p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Gagal Masuk
                    </p>
                    <ul class="list-disc list-inside pl-1 text-[11px] space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" @submit="loading = true" class="space-y-3.5 sm:space-y-4" autocomplete="off">
                @csrf

                <!-- FIELD INPUT CREDENTIAL -->
                <div class="space-y-1.5">
                    <label for="login_input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                        Email / Nama Lengkap / No. Peserta
                    </label>
                    <div class="relative rounded-xl shadow-xs">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <input type="text"
                               name="login_input"
                               id="login_input"
                               value="{{ old('login_input') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="Ketik email admin atau nama peserta"
                               class="block w-full pl-10 pr-3 py-2.5 sm:py-3 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-medium text-slate-800 placeholder-slate-400 transition bg-slate-50/50 focus:bg-white">
                    </div>
                </div>

                <!-- FIELD PASSWORD -->
                <div class="space-y-1.5">
                    <label for="password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                        Password
                    </label>
                    <div class="relative rounded-xl shadow-xs" x-data="{ show: false }">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <input :type="show ? 'text' : 'password'"
                               name="password"
                               id="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="block w-full pl-10 pr-10 py-2.5 sm:py-3 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-medium text-slate-800 placeholder-slate-400 transition bg-slate-50/50 focus:bg-white">

                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition cursor-pointer">
                            <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>
                </div>

                <!-- REMEMBER ME CHECKBOX -->
                <div class="flex items-center justify-between pt-0.5">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5 cursor-pointer">
                        <span class="text-xs text-slate-600 font-medium">Ingat perangkat ini</span>
                    </label>
                </div>

                <!-- SUBMIT BUTTON -->
                <button type="submit"
                        :disabled="loading"
                        :class="loading ? 'opacity-75 cursor-not-allowed' : ''"
                        class="w-full py-2.5 sm:py-3 px-4 rounded-xl btn-primary font-bold text-xs shadow-md shadow-brand-primary flex items-center justify-center gap-2 cursor-pointer">

                    <template x-if="loading">
                        <svg class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>

                    <span x-text="loading ? 'Memverifikasi...' : 'Masuk Ke Sistem'"></span>
                </button>
            </form>
        </div>

        <!-- FOOTER HELP TEXT -->
        <p class="text-left text-[11px] text-slate-400 pb-2 sm:pb-0">
            Mengalami kendala? Hubungi Pengawas Ujian / Administrator.
        </p>
    </div>

    <!-- ========================================== -->
    <!-- SECTION KANAN: DESKTOP ONLY ILLUSTRATION   -->
    <!-- ========================================== -->
    <div class="hidden lg:flex bg-white p-12 lg:p-16 flex-col justify-between items-center relative overflow-hidden min-h-screen select-none">

        <!-- CENTER AREA: ILUSTRASI + FLOATING STATS BADGE -->
        <div class="relative w-full max-w-md my-auto flex flex-col items-center z-10">

            <div class="absolute -top-4 -left-4 bg-white/90 backdrop-blur-md border border-slate-200/80 p-3 rounded-2xl shadow-lg shadow-slate-200/50 flex items-center gap-2.5 z-20">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Status Portal</div>
                    <div class="text-xs font-extrabold text-slate-800">Sistem Normal & Siap</div>
                </div>
            </div>

            <div class="w-full p-6">
                <img src="{{ asset('images/undraw_online-test_cqv0.png') }}"
                     alt="Online Test Illustration"
                     class="w-full h-auto object-contain drop-shadow-md transition-transform duration-300 hover:scale-105">
            </div>

            <div class="absolute -bottom-2 -right-2 bg-white/90 backdrop-blur-md border border-slate-200/80 p-3 rounded-2xl shadow-lg shadow-slate-200/50 flex items-center gap-2.5 z-20">
                <div class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Sinkronisasi Waktu</div>
                    <div class="text-xs font-extrabold text-slate-800">Auto-Save Aktif</div>
                </div>
            </div>

        </div>

        <!-- TEXT INFORMATION -->
        <div class="text-center space-y-1 z-10 max-w-sm">
            <h3 class="text-sm font-extrabold text-slate-800 tracking-wide">Ujian Berbasis Komputer & Mobile</h3>
            <p class="text-xs text-slate-400 leading-relaxed">Pastikan Anda terhubung dengan jaringan resmi dan menggunakan browser versi terbaru.</p>
        </div>

        <!-- DEKORASI ORNAMEN BACKGROUND -->
        <div class="absolute top-12 left-12 w-32 h-32 text-indigo-100 opacity-60 pointer-events-none">
            <svg class="w-full h-full" fill="currentColor" viewBox="0 0 100 100">
                <pattern id="dot-pattern" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="2"/>
                </pattern>
                <rect width="100" height="100" fill="url(#dot-pattern)"/>
            </svg>
        </div>

        <div class="absolute bottom-12 right-12 w-32 h-32 text-blue-100 opacity-60 pointer-events-none">
            <svg class="w-full h-full" fill="currentColor" viewBox="0 0 100 100">
                <rect width="100" height="100" fill="url(#dot-pattern)"/>
            </svg>
        </div>

        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[420px] h-[420px] bg-indigo-50/70 rounded-full blur-3xl -z-10 pointer-events-none"></div>
    </div>

</div>

</body>
</html>
