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

<x-page-header eyebrow="Reservation" title="{{ $reservation->reservation_number }}" description="Stay details, assigned rooms and billing for this booking." active="reservations">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-status-badge :label="str_replace('_', ' ', $reservation->status)" :tone="$statusTones[$reservation->status] ?? 'slate'" />

        @if (in_array($reservation->status, ['pending', 'confirmed'], true))
            <form method="POST" action="{{ route('reservations.check-in', $reservation) }}">
                @csrf
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Check in guest</button>
            </form>
            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}">
                @csrf
                <button type="submit" class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Cancel booking</button>
            </form>
        @endif

        @if ($reservation->status === 'checked_in')
            <form method="POST" action="{{ route('reservations.check-out', $reservation) }}">
                @csrf
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">Check out guest</button>
            </form>
        @endif

        <a href="{{ route('reservations.index') }}" class="ml-auto text-sm font-semibold text-slate-500 hover:text-blue-700">Back to ledger</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Guest</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->guests->first()?->first_name }} {{ $reservation->guests->first()?->last_name }}</p>
            <p class="text-xs text-slate-500">{{ $reservation->guests->first()?->email ?? '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Room</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->rooms->pluck('room_number')->join(', ') ?: '—' }}</p>
            <p class="text-xs text-slate-500">{{ $reservation->rooms->first()?->roomType?->name ?? '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Stay</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $reservation->check_in->format('M j, Y') }}</p>
            <p class="text-xs text-slate-500">until {{ $reservation->check_out->format('M j, Y') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Total</span>
            <p class="mt-1 font-semibold text-slate-900">${{ number_format((float) $reservation->total, 2) }}</p>
            <p class="text-xs text-slate-500">{{ $reservation->guests_count }} guest(s)</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Billing</h2>
            @if ($reservation->invoice)
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Invoice</dt><dd class="font-mono font-semibold text-blue-700">{{ $reservation->invoice->invoice_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>${{ number_format((float) $reservation->invoice->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd>${{ number_format((float) $reservation->invoice->tax, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="font-semibold text-emerald-700">${{ number_format((float) $reservation->invoice->amount_paid, 2) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-100 pt-2"><dt class="font-semibold text-slate-700">Balance</dt><dd class="font-semibold">${{ number_format((float) $reservation->invoice->amount_due, 2) }}</dd></div>
                </dl>
                <a href="{{ route('invoices.show', $reservation->invoice) }}" class="mt-4 inline-block text-sm font-semibold text-blue-600 hover:text-blue-800">Open invoice →</a>
            @else
                <p class="mt-4 text-sm text-slate-500">An invoice is created automatically at check-in.</p>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Stay notes</h2>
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
</x-page-header>
