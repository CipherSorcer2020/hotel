<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }} — Harborview Hotel</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[1.05fr_1fr]">
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-blue-700 via-blue-600 to-emerald-500 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute -left-24 -top-24 h-96 w-96 rounded-full bg-yellow-400/20 blur-3xl"></div>
                <div class="absolute -bottom-32 right-0 h-96 w-96 rounded-full bg-blue-300/30 blur-3xl"></div>
            </div>

            <div class="relative flex items-center gap-3">
                <span class="relative grid h-11 w-11 place-items-center rounded-xl bg-white/15 text-lg font-bold ring-1 ring-white/30">
                    H
                    <span class="absolute -right-1 -top-1 h-3.5 w-3.5 rounded-full border-2 border-blue-700 bg-yellow-400"></span>
                </span>
                <span>
                    <span class="block text-base font-bold leading-tight">Harborview</span>
                    <span class="block text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Hotel OS</span>
                </span>
            </div>

            <div class="relative max-w-lg">
                <span class="inline-flex rounded-full bg-yellow-400 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-950">
                    Staff workspace
                </span>
                <h2 class="mt-6 text-4xl font-bold leading-tight tracking-tight">
                    Every room.<br>Every guest.<br><span class="text-yellow-300">One clear view.</span>
                </h2>
                <p class="mt-5 text-sm leading-relaxed text-blue-50">
                    Check availability, track reservations and keep housekeeping and maintenance in sync — all from one place.
                </p>

                <div class="mt-8 grid grid-cols-3 gap-3">
                    <div class="rounded-xl bg-white/15 p-3 ring-1 ring-white/20 backdrop-blur">
                        <span class="block text-xl font-bold text-emerald-200">24/7</span>
                        <span class="text-[11px] text-blue-50">Live status</span>
                    </div>
                    <div class="rounded-xl bg-white/15 p-3 ring-1 ring-white/20 backdrop-blur">
                        <span class="block text-xl font-bold text-yellow-300">1 view</span>
                        <span class="text-[11px] text-blue-50">All rooms</span>
                    </div>
                    <div class="rounded-xl bg-white/15 p-3 ring-1 ring-white/20 backdrop-blur">
                        <span class="block text-xl font-bold text-white">3 roles</span>
                        <span class="text-[11px] text-blue-50">Right access</span>
                    </div>
                </div>
            </div>

            <p class="relative text-xs text-blue-100">© {{ date('Y') }} Harborview Hotel</p>
        </aside>

        <main class="flex items-center justify-center px-5 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="relative grid h-10 w-10 place-items-center rounded-xl bg-blue-600 text-lg font-bold text-white">
                        H
                        <span class="absolute -right-1 -top-1 h-3 w-3 rounded-full border-2 border-white bg-yellow-400"></span>
                    </span>
                    <span class="text-sm font-bold">Harborview Hotel</span>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-xl shadow-blue-100/60 sm:p-9">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-center text-xs text-slate-400">
                    Authorized hotel staff only. Access is based on your assigned role.
                </p>
            </div>
        </main>
    </div>
</body>
</html>
