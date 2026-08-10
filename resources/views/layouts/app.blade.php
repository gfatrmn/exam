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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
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

        .app-sidebar-header {
            padding-top: calc(env(safe-area-inset-top) + 1rem);
        }
    </style>
</head>

<body class="h-full text-slate-800 antialiased selection:bg-indigo-500 selection:text-white" x-data="{ sidebarOpen: false, profileDropdownOpen: false }">

    @php
        $currentUser = Auth::guard('web')->user() ?? Auth::guard('peserta')->user();
        $userName = $currentUser->name ?? $currentUser->nama_lengkap ?? 'Pengguna';
        $userEmail = $currentUser->email ?? $currentUser->nomor_peserta ?? '-';
        $initial = strtoupper(substr($userName, 0, 1));
        $isAdmin = Auth::guard('web')->check();
    @endphp

    <div class="app-shell flex flex-col md:flex-row relative w-full max-w-[100vw]">

        <!-- ========================================================================= -->
        <!-- 1. SIDEBAR -->
        <!-- ========================================================================= -->

        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm md:hidden" x-cloak></div>

        <!-- Sidebar Container -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="app-sidebar fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out md:sticky md:top-0 md:translate-x-0 md:flex md:flex-col md:shrink-0 border-r border-slate-800 shadow-xl flex flex-col">

            <!-- Sidebar Header / Logo -->
            <div
                class="app-sidebar-header flex items-center justify-between h-16 px-6 bg-slate-950/50 border-b border-slate-800/80 shrink-0">
                <a href="{{ $isAdmin ? route('admin.dashboard') : route('peserta.dashboard') }}" class="flex items-center gap-3 group">
                    <div
                        class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-transform shrink-0">
                        P
                    </div>
                    <div>
                        <span class="font-bold text-slate-100 text-base tracking-wide block leading-none">SELEKSI PKL</span>
                        <span class="text-[10px] text-slate-400 tracking-wider uppercase mt-1 block">CAT System v1.0</span>
                    </div>
                </a>
                <button @click="sidebarOpen = false"
                    class="md:hidden text-slate-400 hover:text-white focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto py-6 px-4 space-y-1 no-scrollbar">

                <!-- MENU UTAMA -->
                <div class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Utama</div>

                <!-- DITAMPILKAN HANYA UNTUK ADMIN -->
                @auth('web')
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        Dashboard Admin
                    </a>
                @endauth

                <!-- DITAMPILKAN UNTUK PESERTA -->
                @auth('peserta')
                    <a href="{{ route('peserta.dashboard') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('peserta.dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        Dashboard Peserta
                    </a>
                @endauth

                <!-- MASTER DATA & PELAKSANAAN (HANYA DITAMPILKAN UNTUK ADMIN) -->
                @auth('web')
                    <div class="pt-6 px-3 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Master Data</div>

                    <a href="{{ route('admin.peserta.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.peserta.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        Data Peserta
                    </a>

                    <a href="{{ route('admin.kategori.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.kategori.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        Kategori Soal
                    </a>

                    <a href="{{ route('admin.soal.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.soal.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                        </svg>
                        Bank Soal
                    </a>

                    <div class="pt-6 px-3 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Pelaksanaan</div>

                    <a href="{{ route('admin.ujian.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.ujian.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        Jadwal Ujian
                    </a>

                    <a href="{{ route('admin.monitoring.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.monitoring.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Monitoring Real-time
                    </a>

                    <a href="{{ route('admin.hasil.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.hasil.*') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        Hasil & Ranking
                    </a>
                @endauth

            </div>

            <!-- Sidebar Footer / Info User -->
            <div class="p-4 bg-slate-950/40 border-t border-slate-800/80 shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-full bg-slate-800 flex items-center justify-center text-slate-300 font-semibold border border-slate-700 shrink-0">
                        {{ $initial }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-200 truncate">{{ $userName }}</p>
                        <p class="text-[11px] text-slate-400 truncate">{{ $userEmail }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- ========================================================================= -->
        <!-- 2. NAVBAR & MAIN CONTENT CONTAINER -->
        <!-- ========================================================================= -->

        <div class="flex-1 flex flex-col min-w-0">

            <!-- NAVBAR -->
            <header
                class="app-header h-16 bg-white border-b border-slate-200/80 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-20 shadow-sm">

                <div class="flex items-center gap-4 min-w-0">
                    <button @click="sidebarOpen = true"
                        class="md:hidden text-slate-500 hover:text-slate-700 focus:outline-none p-1.5 rounded-lg border border-slate-200 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <h1 class="text-lg font-bold text-slate-800 tracking-tight truncate">
                        @yield('header', 'Sistem Seleksi PKL')
                    </h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">

                    <!-- Server Clock Badge -->
                    <div
                        class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-xs font-medium text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="server-clock">{{ now()->format('H:i:s') }} WIB</span>
                    </div>

                    <!-- Profile Dropdown -->
                    <div class="relative" @click.outside="profileDropdownOpen = false">
                        <button @click="profileDropdownOpen = !profileDropdownOpen"
                            class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-slate-100 transition-colors focus:outline-none">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-sm shrink-0">
                                {{ $initial }}
                            </div>
                            <svg class="w-4 h-4 text-slate-500 transition-transform duration-200"
                                :class="profileDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="profileDropdownOpen" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-30 divide-y divide-slate-100"
                            x-cloak>

                            <div class="px-4 py-2.5">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ $userName }}</p>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $userEmail }}</p>
                            </div>

                            <div class="py-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 font-medium flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

            <!-- MAIN CONTENT AREA -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 bg-slate-50/50">
                @yield('content')
            </main>

        </div>

    </div>

    <!-- Live Jam Server Script -->
    <script>
        setInterval(() => {
            const clockEl = document.getElementById('server-clock');
            if (clockEl) {
                const now = new Date();
                clockEl.innerText = now.toLocaleTimeString('id-ID') + ' WIB';
            }
        }, 1000);
    </script>
</body>

</html>
