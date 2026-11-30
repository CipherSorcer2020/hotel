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

<x-page-header eyebrow="Guest profile" title="{{ $guest->first_name }} {{ $guest->last_name }}" description="Contact details and recent stays at Anna Hotel." active="guests">
    <div class="grid gap-6 lg:grid-cols-[1fr_2fr]">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-800">Profile</h2>
                <a href="{{ route('guests.edit', $guest) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">Edit</a>
            </div>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-xs uppercase tracking-wide text-slate-400">Email</dt><dd class="text-slate-700">{{ $guest->email ?? '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-400">Phone</dt><dd class="text-slate-700">{{ $guest->phone ?? '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-400">Nationality</dt><dd class="text-slate-700">{{ $guest->nationality ?? '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-400">ID document</dt><dd class="text-slate-700">{{ $guest->id_document ?? '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-400">Date of birth</dt><dd class="text-slate-700">{{ $guest->date_of_birth?->format('M j, Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-400">Address</dt><dd class="text-slate-700">{{ $guest->address ?? '—' }}</dd></div>
            </dl>
            @if ($guest->notes)
                <p class="mt-4 rounded-lg bg-yellow-50 p-3 text-xs text-yellow-800">{{ $guest->notes }}</p>
            @endif
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3">
                <h2 class="text-sm font-bold text-slate-800">Recent stays</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($guest->reservations as $reservation)
                    <a href="{{ route('reservations.show', $reservation) }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 transition hover:bg-blue-50/40">
                        <div>
                            <span class="font-mono text-xs font-semibold text-blue-700">{{ $reservation->reservation_number }}</span>
                            <span class="block text-xs text-slate-500">
                                {{ $reservation->check_in->format('M j') }} – {{ $reservation->check_out->format('M j, Y') }}
                                · {{ $reservation->rooms->pluck('room_number')->join(', ') }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-semibold text-slate-700">${{ number_format((float) $reservation->total, 2) }}</span>
                            <x-status-badge :label="str_replace('_', ' ', $reservation->status)" :tone="$statusTones[$reservation->status] ?? 'slate'" />
                        </div>
                    </a>
                @empty
                    <p class="px-4 py-10 text-center text-sm text-slate-500">No reservations on file yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-page-header>
