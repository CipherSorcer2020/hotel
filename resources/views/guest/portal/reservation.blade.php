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

<x-portal-page-header eyebrow="Reservation" title="{{ $reservation->reservation_number }}" description="Your stay details, room assignment and billing summary." active="reservations">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-status-badge :label="str_replace('_', ' ', $reservation->status)" :tone="$statusTones[$reservation->status] ?? 'slate'" />
        @if ($reservation->status === 'checked_in')
            <a href="{{ route('guest.requests') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">Request something</a>
        @endif
        <a href="{{ route('guest.reservations') }}" class="ml-auto text-sm font-semibold text-slate-500 hover:text-blue-700">Back to my stays</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Check-in</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->check_in->format('M j, Y') }}</p>
            <p class="text-xs text-slate-500">{{ $reservation->check_in->format('g:i A') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Check-out</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->check_out->format('M j, Y') }}</p>
            <p class="text-xs text-slate-500">{{ $reservation->check_out->format('g:i A') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Room</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->rooms->pluck('room_number')->join(', ') ?: 'To be assigned' }}</p>
            <p class="text-xs text-slate-500">{{ $reservation->rooms->first()?->roomType?->name ?? '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Guests</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->guests_count }}</p>
            <p class="text-xs text-slate-500">Total ${{ number_format((float) $reservation->total, 2) }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Billing</h2>
            @if ($reservation->invoice)
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Invoice</dt><dd class="font-mono font-semibold text-blue-700">{{ $reservation->invoice->invoice_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd>${{ number_format((float) $reservation->invoice->total, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="font-semibold text-emerald-700">${{ number_format((float) $reservation->invoice->amount_paid, 2) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-100 pt-2"><dt class="font-semibold text-slate-700">Balance</dt><dd class="font-semibold">${{ number_format((float) $reservation->invoice->amount_due, 2) }}</dd></div>
                </dl>
                <a href="{{ route('guest.invoices.show', $reservation->invoice) }}" class="mt-4 inline-block text-sm font-semibold text-blue-600 hover:text-blue-800">Open invoice →</a>
            @else
                <p class="mt-4 text-sm text-slate-500">An invoice will appear here after check-in.</p>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Your notes</h2>
            <p class="mt-4 text-sm text-slate-600">{{ $reservation->special_requests ?: 'No special requests on file.' }}</p>
            <div class="mt-4 space-y-2">
                @foreach ($reservation->rooms as $room)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        Room <span class="font-semibold text-slate-800">{{ $room->room_number }}</span>
                        · ${{ number_format((float) $room->pivot->price_per_night, 2) }} per night
                        · Floor {{ $room->floor?->floor_number ?? '—' }}
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-portal-page-header>
