<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} — PT. Sanger</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex items-center justify-center bg-[#f4f5f7] p-4">
            <div class="w-full sm:max-w-md">
                <div class="bg-white shadow-xl rounded-2xl overflow-hidden">
                    <a href="/" class="flex flex-col items-center bg-[#093D31] px-8 py-9">
                        <img src="{{ asset('images/sanger-logo.png') }}" alt="PT. Sanger" class="h-9 w-auto" style="filter: brightness(0) invert(1);">
                        <span class="mt-3 text-[11px] tracking-widest uppercase text-white/60 font-semibold">Sistem Pendukung Keputusan</span>
                    </a>

                    <div class="px-8 py-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
