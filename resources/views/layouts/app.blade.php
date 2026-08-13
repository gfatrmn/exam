<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Sistem Seleksi PKL'))</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            letter-spacing: -0.011em;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        h1,
        h2,
        h3,
        h4,
        .font-heading {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
        }

        [x-cloak] {
            display: none !important;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .app-shell {
            min-height: 100vh;
            min-height: 100dvh;
        }

        .app-sidebar {
            height: 100vh;
            height: 100dvh;
        }

        .app-header {
            padding-top: env(safe-area-inset-top);
        }
    </style>
</head>

<body class="h-full text-slate-800 antialiased selection:bg-indigo-500 selection:text-white" x-data="{ sidebarOpen: false, profileDropdownOpen: false }">

    @php
        $isAdmin = Auth::guard('web')->check();
        $isPeserta = Auth::guard('peserta')->check();

        $currentUser = $isAdmin ? Auth::guard('web')->user() : Auth::guard('peserta')->user();
        $userName = $currentUser->name ?? ($currentUser->nama_lengkap ?? 'Pengguna');
        $userEmail = $currentUser->email ?? ($currentUser->nomor_peserta ?? '-');
        $roleLabel = $isAdmin ? 'Administrator' : 'Peserta Seleksi';

        // Cek apakah halaman ini meminta penyembunyian sidebar & layout standar (misal mode pengerjaan ujian)
        $isExamMode = View::hasSection('hide_sidebar') && View::getSection('hide_sidebar');
    @endphp

    <div class="app-shell flex flex-col md:flex-row relative w-full max-w-[100vw]">

        <!-- ========================================================================= -->
        <!-- 1. SIDEBAR NAVIGATION (HANYA UNTUK ADMIN & JIKA BUKAN MODE UJIAN) -->
        <!-- ========================================================================= -->
        @if ($isAdmin && !$isExamMode)
            <!-- Mobile Sidebar Backdrop (z-40) -->
            <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm md:hidden" x-cloak></div>

            <!-- Sidebar Container Admin -->
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="app-sidebar fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out md:sticky md:top-0 md:translate-x-0 md:flex md:flex-col md:shrink-0 border-r border-slate-800/80 shadow-xl flex flex-col">

                <!-- Sidebar Header / Logo (Bersih & Rapi Tanpa Garis Terpotong / CAT System) -->
                <div class="flex items-center justify-between h-16 px-5 border-b border-slate-800/80 shrink-0">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                        <div
                            class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-transform shrink-0">
                            P
                        </div>
                        <span class="font-bold text-slate-100 text-base tracking-wide block leading-none">
                            SELEKSI PKL
                        </span>
                    </a>
                    <button @click="sidebarOpen = false"
                        class="md:hidden text-slate-400 hover:text-white focus:outline-none p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation Links Admin -->
                <div class="flex-1 overflow-y-auto py-4 px-3 space-y-0.5 no-scrollbar">

                    <div class="px-3 pt-1 pb-1 text-xs font-semibold tracking-wider text-slate-500 uppercase">Utama
                    </div>

                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        Dashboard Admin
                    </a>

                    <div class="pt-3 px-3 pb-1 text-xs font-semibold tracking-wider text-slate-500 uppercase">Master
                        Data</div>

                    <a href="{{ route('admin.peserta.index') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.peserta.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        Data Peserta
                    </a>

                    <a href="{{ route('admin.kategori.index') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.kategori.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        Kategori Soal
                    </a>

                    <a href="{{ route('admin.soal.index') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.soal.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                        </svg>
                        Bank Soal
                    </a>

                    <div class="pt-3 px-3 pb-1 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        Pelaksanaan</div>

                    <a href="{{ route('admin.ujian.index') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.ujian.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        Jadwal Ujian
                    </a>

                    <a href="{{ route('admin.monitoring.index') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.monitoring.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Monitoring Real-time
                    </a>

                    <a href="{{ route('admin.hasil.index') }}"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-md font-medium transition-colors {{ request()->routeIs('admin.hasil.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        Hasil & Ranking
                    </a>

                </div>
            </aside>
        @endif

        <!-- ========================================================================= -->
        <!-- 2. MAIN CONTENT AREA -->
        <!-- ========================================================================= -->
        <div class="flex-1 flex flex-col min-w-0">

            @if (!$isExamMode)
                <!-- NAVBAR HEADER UTAMA -->
                <header
                    class="app-header h-16 bg-white border-b border-slate-200/80 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-20 shadow-xs">

                    <!-- SISI KIRI: HAMBURGER & TITLE PAGE -->
                    <div class="flex items-center gap-4 min-w-0">
                        @if ($isAdmin)
                            <button @click="sidebarOpen = true"
                                class="md:hidden text-slate-500 hover:text-slate-800 focus:outline-none p-1.5 rounded-lg shrink-0 cursor-pointer">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                        @else
                            <!-- LOGO HEADER KHUSUS PESERTA -->
                            <a href="{{ route('peserta.dashboard') }}" class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold text-base shadow-md shadow-indigo-500/20 shrink-0">
                                    P
                                </div>
                                <span
                                    class="font-bold text-slate-800 text-sm tracking-tight hidden sm:inline-block">SELEKSI
                                    PKL</span>
                            </a>
                        @endif

                        <h1
                            class="text-base sm:text-lg font-bold text-slate-800 tracking-tight truncate border-l border-slate-200 pl-3 sm:pl-4">
                            @yield('header', 'Sistem Seleksi PKL')
                        </h1>
                    </div>

                    <!-- SISI KANAN: IKON USER & DROPDOWN MENU -->
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="relative" @click.outside="profileDropdownOpen = false">
                            <button @click="profileDropdownOpen = !profileDropdownOpen"
                                class="flex items-center gap-2.5 p-1.5 rounded-xl hover:bg-slate-100/80 transition-all focus:outline-none cursor-pointer group">

                                <!-- IKON USER SVG -->
                                <div
                                    class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm group-hover:bg-indigo-700 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>

                                <!-- NAMA USER LOGGED IN -->
                                <span
                                    class="text-xs font-bold text-slate-700 group-hover:text-slate-900 hidden sm:inline-block truncate max-w-[150px]">
                                    {{ $userName }}
                                </span>

                                <!-- CHEVRON ICON -->
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 transition-transform duration-200"
                                    :class="profileDropdownOpen ? 'rotate-180' : ''" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- DROPDOWN MENU MODERN -->
                            <div x-show="profileDropdownOpen" x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 -translate-y-1" x-cloak
                                class="absolute right-0 mt-2 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-30 divide-y divide-slate-100">

                                <!-- HEADER DROPDOWN INFORMASI USER -->
                                <div class="px-4 py-3 bg-slate-50/50">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $userName }}</p>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-100 shrink-0">
                                            {{ $roleLabel }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 font-mono truncate mt-1">{{ $userEmail }}
                                    </p>
                                </div>

                                <!-- ACTION TOMBOL LOGOUT -->
                                <div class="pt-1.5 px-1.5">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                            class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors flex items-center gap-2 cursor-pointer">
                                            <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>
                                            Keluar Sistem
                                        </button>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </header>
            @endif

            <!-- AREA KONTEN UTAMA -->
            <main class="{{ $isExamMode ? 'flex-1 bg-[#F8FAFC]' : 'flex-1 p-4 sm:p-6 lg:p-8 bg-slate-50/50' }}">
                @yield('content')
            </main>

        </div>

    </div>
</body>

</html>
