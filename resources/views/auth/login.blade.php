<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">

    @php
        $appName = \App\Models\SystemSetting::get('app_name', 'Portal Seleksi PKL');
        $primaryColor = \App\Models\SystemSetting::get('primary_color', '#4f46e5');
        $appLogo = \App\Models\SystemSetting::get('app_logo', null);

        $fixHex = fn($hex) => str_starts_with(trim($hex ?? ''), '#') ? trim($hex) : '#' . trim($hex);
        $primaryColor = $fixHex($primaryColor);
    @endphp

    <title>Login Universal — {{ e($appName) }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        :root {
            --brand-primary: {{ $primaryColor }};
        }

        ::selection { background-color: var(--brand-primary) !important; color: #ffffff !important; }
        ::-moz-selection { background-color: var(--brand-primary) !important; color: #ffffff !important; }

        .btn-brand-primary {
            background-color: var(--brand-primary) !important;
            color: #ffffff !important;
            transition: all 0.2s ease-in-out;
        }
        .btn-brand-primary:hover {
            background-color: color-mix(in srgb, var(--brand-primary) 85%, #000) !important;
            box-shadow: 0 4px 12px -2px color-mix(in srgb, var(--brand-primary) 40%, transparent) !important;
        }

        .text-brand-primary {
            color: var(--brand-primary) !important;
        }

        .focus-ring-brand:focus {
            outline: none !important;
            border-color: var(--brand-primary) !important;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand-primary) 20%, transparent) !important;
        }

        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 font-sans antialiased text-slate-800 h-full overflow-hidden">

<div class="h-screen w-full grid grid-cols-1 lg:grid-cols-2 overflow-hidden" x-data="{ loading: false }">

    <div class="w-full h-full flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-hidden" style="background-color: var(--brand-primary);">

        <div class="absolute -top-24 -left-24 w-80 h-80 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-24 w-80 h-80 bg-black/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="w-full max-w-sm bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-white/20 p-5 sm:p-7 space-y-4 z-10 my-auto">

            <div class="text-center space-y-2">
                <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white p-2 shadow-md ring-4 ring-slate-100 flex items-center justify-center overflow-hidden shrink-0 border border-slate-200">
                    @if ($appLogo)
                        <img src="{{ asset('storage/' . $appLogo) }}"
                             alt="Logo {{ e($appName) }}"
                             loading="eager"
                             class="w-full h-full object-contain block rounded-full">
                    @else
                        <img src="{{ asset('images/undraw_online-test_cqv0.png') }}"
                             alt="Logo Default"
                             loading="eager"
                             class="w-full h-full object-contain block">
                    @endif
                </div>

                <div class="space-y-0.5">
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Selamat Datang</h1>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-medium leading-tight">
                        <!-- Masuk ke Akun Administrator / Peserta Ujian. -->
                    </p>
                </div>
            </div>

            @if ($errors->any())
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] space-y-0.5 shadow-sm">
                    <p class="font-bold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Gagal Masuk
                    </p>
                    <ul class="list-disc list-inside pl-1 text-[10px] space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ e($error) }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" @submit="loading = true" class="space-y-3" autocomplete="off">
                @csrf

                <div class="space-y-1">
                    <label for="login_input" class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">
                        Email / Nama / No. Peserta
                    </label>
                    <div class="relative rounded-lg">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <input type="text"
                               name="login_input"
                               id="login_input"
                               value="{{ old('login_input') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="Masukkan kredensial Anda"
                               class="block w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-200 focus-ring-brand font-medium text-slate-800 placeholder-slate-400 transition bg-slate-50/50 focus:bg-white">
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="password" class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">
                        Password
                    </label>
                    <div class="relative rounded-lg" x-data="{ show: false }">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input :type="show ? 'text' : 'password'"
                               name="password"
                               id="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="block w-full pl-9 pr-9 py-2 text-xs rounded-lg border border-slate-200 focus-ring-brand font-medium text-slate-800 placeholder-slate-400 transition bg-slate-50/50 focus:bg-white">

                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition cursor-pointer">
                            <svg x-show="!show" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="show" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-1.5 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-primary focus:ring-brand-primary w-3 h-3 cursor-pointer">
                        <span class="text-[11px] text-slate-600 font-medium">Ingat perangkat ini</span>
                    </label>
                </div>

                <button type="submit"
                        :disabled="loading"
                        :class="loading ? 'opacity-75 cursor-not-allowed' : ''"
                        class="w-full py-2 px-3 rounded-lg btn-brand-primary font-bold text-xs flex items-center justify-center gap-2 cursor-pointer shadow-md active:scale-98 transition-all">

                    <template x-if="loading">
                        <svg class="animate-spin w-3.5 h-3.5 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>

                    <span x-text="loading ? 'Memverifikasi...' : 'Masuk'"></span>
                </button>
            </form>

            <p class="text-center text-[10px] text-slate-400 pt-1 border-t border-slate-100">
                Kendala login? Hubungi Administrator Ujian.
            </p>
        </div>

    </div>

    <div class="hidden lg:flex bg-slate-50 p-8 flex-col justify-between items-center relative overflow-hidden h-full select-none border-l border-slate-200/60">

        <div class="relative w-full max-w-sm my-auto flex flex-col items-center z-10">

            <div class="absolute -top-2 -left-2 bg-white/90 backdrop-blur-md border border-slate-200/80 p-2.5 rounded-xl shadow-md flex items-center gap-2 z-20">
                <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-[9px] font-bold text-slate-400 uppercase">Ujian Online</div>
                    <div class="text-[11px] font-extrabold text-slate-800">Siap Menguji Kemampuan</div>
                </div>
            </div>

            <div class="w-full p-4">
                <img src="{{ asset('images/undraw_online-test_cqv0.png') }}"
                     alt="Online Test Illustration"
                     loading="lazy"
                     class="w-full max-h-[260px] object-contain drop-shadow-md transition-transform duration-300 hover:scale-105">
            </div>

            <div class="absolute -bottom-2 -right-2 bg-white/90 backdrop-blur-md border border-slate-200/80 p-2.5 rounded-xl shadow-md flex items-center gap-2 z-20">
                <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-[9px] font-bold text-slate-400 uppercase">Pengerjaan Mudah</div>
                    <div class="text-[11px] font-extrabold text-slate-800">Fokus Pada Jawaban</div>
                </div>
            </div>

        </div>

        <div class="text-center space-y-0.5 z-10 max-w-xs pb-5">
            <h3 class="text-xs font-extrabold text-slate-800 tracking-wide">Ujian Berbasis Komputer &amp; Mobile</h3>
            <p class="text-[11px] text-slate-400 leading-tight">Gunakan browser terbaru dan pastikan koneksi stabil.</p>
        </div>

        <div class="absolute top-8 left-8 w-24 h-24 text-indigo-100 opacity-60 pointer-events-none">
            <svg class="w-full h-full" fill="currentColor" viewBox="0 0 100 100">
                <pattern id="dot-pattern" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="2"/>
                </pattern>
                <rect width="100" height="100" fill="url(#dot-pattern)"/>
            </svg>
        </div>

        <div class="absolute bottom-8 right-8 w-24 h-24 text-blue-100 opacity-60 pointer-events-none">
            <svg class="w-full h-full" fill="currentColor" viewBox="0 0 100 100">
                <rect width="100" height="100" fill="url(#dot-pattern)"/>
            </svg>
        </div>

        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[350px] h-[350px] bg-indigo-50/70 rounded-full blur-3xl -z-10 pointer-events-none"></div>
    </div>

</div>

</body>
</html>
