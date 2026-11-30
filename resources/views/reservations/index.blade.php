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

<x-page-header eyebrow="Front desk" title="Reservations" description="Bookings, arrivals and departures across the property." active="reservations">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($statuses as $statusOption)
            <a href="{{ route('reservations.index', ['status' => $statusOption]) }}"
               class="rounded-xl border bg-white p-3 shadow-sm transition hover:border-blue-300 {{ $status === $statusOption ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
                <span class="block text-xs capitalize text-slate-500">{{ str_replace('_', ' ', $statusOption) }}</span>
                <span class="mt-1 block text-xl font-bold tabular-nums text-slate-900">{{ $counts[$statusOption] }}</span>
            </a>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/70 px-4 py-3">
            <h2 class="text-sm font-bold text-slate-800">Reservation ledger</h2>
            <a href="{{ route('reservations.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">New reservation</a>
        </div>

        <form method="GET" action="{{ route('reservations.index') }}" class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search reference or guest" class="min-w-56 flex-1 rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <select name="status" class="rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All statuses</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ str_replace('_', ' ', ucfirst($statusOption)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Reservation</th>
                        <th class="px-4 py-3 font-semibold">Guest</th>
                        <th class="px-4 py-3 font-semibold">Room</th>
                        <th class="px-4 py-3 font-semibold">Stay</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Total</th>
                        <th class="px-4 py-3 font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reservations as $reservation)
                        <tr class="hover:bg-blue-50/40">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-blue-700">{{ $reservation->reservation_number }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $reservation->guests->first()?->first_name }} {{ $reservation->guests->first()?->last_name }}
                                <span class="block text-xs text-slate-500">{{ $reservation->guests_count }} guest(s)</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $reservation->rooms->pluck('room_number')->join(', ') ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                {{ $reservation->check_in->format('M j') }} – {{ $reservation->check_out->format('M j, Y') }}
                            </td>
                            <td class="px-4 py-3"><x-status-badge :label="str_replace('_', ' ', $reservation->status)" :tone="$statusTones[$reservation->status] ?? 'slate'" /></td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">${{ number_format((float) $reservation->total, 2) }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('reservations.show', $reservation) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">No reservations match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-4">{{ $reservations->links() }}</div>
</x-page-header>
