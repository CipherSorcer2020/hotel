@props(['title' => 'Anna Hotel', 'active' => ''])

@php
    $role = Auth::user()?->role ?? 'receptionist';
    $roleLabel = match ($role) {
        'admin' => 'Administrator',
        'manager' => 'Manager',
        'housekeeper' => 'Housekeeping',
        'maintenance' => 'Maintenance',
        'guest' => 'Guest',
        default => 'Receptionist',
    };

    $canSeeFront = in_array($role, ['admin', 'manager', 'receptionist'], true);
    $canSeeHousekeeping = in_array($role, ['admin', 'manager', 'housekeeper'], true);
    $canSeeMaintenance = in_array($role, ['admin', 'manager', 'maintenance'], true);

    $navLinkClass = fn (string $key): string => $active === $key
        ? 'rounded-lg bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700'
        : 'rounded-lg px-3 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-blue-700';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} — Anna Hotel</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-blue-200/40 blur-3xl"></div>
        <div class="absolute -right-24 top-24 h-80 w-80 rounded-full bg-emerald-200/40 blur-3xl"></div>
        <div class="absolute bottom-0 left-1/3 h-64 w-64 rounded-full bg-yellow-200/40 blur-3xl"></div>
    </div>

    <header class="sticky top-0 z-30 border-b border-blue-100 bg-white/85 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="relative grid h-10 w-10 place-items-center rounded-xl bg-blue-600 text-lg font-bold text-white shadow-lg shadow-blue-200">
                    H
                    <span class="absolute -right-1 -top-1 h-3 w-3 rounded-full border-2 border-white bg-yellow-400"></span>
                </span>
                <span>
                    <span class="block text-sm font-bold leading-tight tracking-tight text-slate-900">Anna Hotel</span>
                    <span class="block text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-500">Hotel OS</span>
                </span>
            </a>

            <nav class="order-3 flex w-full flex-wrap items-center gap-1 sm:order-none sm:w-auto">
                @if ($canSeeFront)
                    <a href="{{ route('rooms.index') }}" class="{{ $navLinkClass('front') }}">Front desk</a>
                    <a href="{{ route('reservations.index') }}" class="{{ $navLinkClass('reservations') }}">Reservations</a>
                    <a href="{{ route('guests.index') }}" class="{{ $navLinkClass('guests') }}">Guests</a>
                    <a href="{{ route('invoices.index') }}" class="{{ $navLinkClass('billing') }}">Billing</a>
                    <a href="{{ route('guest-requests.index') }}" class="{{ $navLinkClass('guest-requests') }}">Guest requests</a>
                @endif
                @if ($canSeeHousekeeping)
                    <a href="{{ route('housekeeping-tasks.index') }}" class="{{ $navLinkClass('tasks') }}">Tasks</a>
                    <a href="{{ route('rooms.housekeeping') }}" class="{{ $navLinkClass('housekeeping') }}">Housekeeping rooms</a>
                @endif
                @if ($canSeeMaintenance)
                    <a href="{{ route('maintenance-requests.index') }}" class="{{ $navLinkClass('requests') }}">Requests</a>
                    <a href="{{ route('rooms.maintenance') }}" class="{{ $navLinkClass('maintenance') }}">Maintenance rooms</a>
                @endif
            </nav>

            <div class="flex items-center gap-3">
                <span class="hidden rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 sm:inline-flex">
                    {{ $roleLabel }}
                </span>
                <span class="hidden text-sm font-medium text-slate-600 md:inline">{{ Auth::user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-blue-300 hover:text-blue-700">
                        Log out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-7xl px-4 pb-8 text-xs text-slate-400 sm:px-6 lg:px-8">
        Anna Hotel · Staff workspace
    </footer>
</body>
</html>
