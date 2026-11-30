@php
    $statusTones = [
        'pending' => 'yellow',
        'confirmed' => 'blue',
        'checked_in' => 'emerald',
        'checked_out' => 'slate',
        'cancelled' => 'red',
        'no_show' => 'orange',
    ];
@endphp

<x-portal-shell title="Your stay" active="overview">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 via-blue-600 to-emerald-500 px-6 py-8 text-white shadow-xl shadow-blue-200/50 sm:px-8">
        <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-yellow-400/25 blur-2xl"></div>
        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex rounded-full bg-yellow-400 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-950">
                    Guest overview
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Hello, {{ $guest->first_name }}</h1>
                <p class="mt-2 text-sm text-blue-50">
                    {{ $current ? 'You are currently staying with us. Everything you need is below.' : 'Keep track of your upcoming and past stays at Anna Hotel.' }}
                </p>
            </div>
            @if ($current)
                <div class="shrink-0 rounded-2xl border border-white/25 bg-white/15 px-6 py-4 backdrop-blur">
                    <span class="block text-3xl font-bold tabular-nums">{{ $current->rooms->pluck('room_number')->join(', ') ?: '—' }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-blue-50">Your room</span>
                </div>
            @endif
        </div>
    </section>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Active requests</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums text-slate-900">{{ $activeRequests }}</span>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Outstanding balance</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums {{ $balance > 0 ? 'text-yellow-700' : 'text-emerald-700' }}">${{ number_format($balance, 2) }}</span>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Upcoming stays</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums text-slate-900">{{ $upcoming->count() }}</span>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Past stays</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums text-slate-900">{{ $history->count() }}</span>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Current stay</h2>
            @if ($current)
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <x-status-badge label="Checked in" tone="emerald" />
                    <span class="font-mono text-xs font-semibold text-blue-700">{{ $current->reservation_number }}</span>
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Room</dt><dd class="font-semibold">{{ $current->rooms->pluck('room_number')->join(', ') ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Room type</dt><dd class="font-semibold">{{ $current->rooms->first()?->roomType?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Check-out</dt><dd class="font-semibold">{{ $current->check_out->format('M j, Y g:i A') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Balance</dt><dd class="font-semibold text-yellow-700">${{ number_format((float) ($current->invoice?->amount_due ?? 0), 2) }}</dd></div>
                </dl>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="{{ route('guest.reservations.show', $current) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">View stay</a>
                    <a href="{{ route('guest.requests') }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Send a request</a>
                </div>
            @else
                <p class="mt-4 text-sm text-slate-500">You are not checked in right now. Your upcoming stays are listed below.</p>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Quick links</h2>
            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                <a href="{{ route('guest.reservations') }}" class="rounded-xl bg-blue-50 p-4 transition hover:bg-blue-100">
                    <span class="block text-sm font-bold text-blue-800">My stays</span>
                    <span class="mt-1 block text-xs text-blue-600">Dates, rooms and confirmations</span>
                </a>
                <a href="{{ route('guest.invoices') }}" class="rounded-xl bg-emerald-50 p-4 transition hover:bg-emerald-100">
                    <span class="block text-sm font-bold text-emerald-800">Bills</span>
                    <span class="mt-1 block text-xs text-emerald-600">Charges, payments and balance</span>
                </a>
                <a href="{{ route('guest.requests') }}" class="rounded-xl bg-yellow-50 p-4 transition hover:bg-yellow-100">
                    <span class="block text-sm font-bold text-yellow-800">Requests</span>
                    <span class="mt-1 block text-xs text-yellow-700">Ask reception for anything</span>
                </a>
                <a href="{{ route('guest.reservations') }}" class="rounded-xl bg-slate-50 p-4 transition hover:bg-slate-100">
                    <span class="block text-sm font-bold text-slate-800">Stay history</span>
                    <span class="mt-1 block text-xs text-slate-500">Past visits at Anna Hotel</span>
                </a>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Upcoming</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($upcoming as $item)
                    <a href="{{ route('guest.reservations.show', $item) }}" class="flex items-center justify-between gap-3 py-3 transition hover:text-blue-700">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->check_in->format('M j') }} – {{ $item->check_out->format('M j') }}</p>
                            <p class="text-xs text-slate-500">{{ $item->reservation_number }} · {{ $item->rooms->pluck('room_number')->join(', ') ?: 'Room assigned later' }}</p>
                        </div>
                        <x-status-badge :label="str_replace('_', ' ', $item->status)" :tone="$statusTones[$item->status] ?? 'slate'" />
                    </a>
                @empty
                    <p class="py-4 text-sm text-slate-500">No upcoming stays.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Recent history</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($history as $item)
                    <a href="{{ route('guest.reservations.show', $item) }}" class="flex items-center justify-between gap-3 py-3 transition hover:text-blue-700">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->check_in->format('M j, Y') }}</p>
                            <p class="text-xs text-slate-500">{{ $item->reservation_number }} · Room {{ $item->rooms->pluck('room_number')->join(', ') ?: '—' }}</p>
                        </div>
                        <x-status-badge :label="str_replace('_', ' ', $item->status)" :tone="$statusTones[$item->status] ?? 'slate'" />
                    </a>
                @empty
                    <p class="py-4 text-sm text-slate-500">No past stays yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-portal-shell>
