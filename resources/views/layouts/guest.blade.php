<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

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
            .shadow-brand-primary { box-shadow: 0 4px 6px -1px color-mix(in srgb, var(--brand-primary) 30%, transparent) !important; }
        </style>
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
