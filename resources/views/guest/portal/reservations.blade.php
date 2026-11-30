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

<x-portal-page-header eyebrow="My stays" title="Your reservations" description="Every booking linked to your guest profile, from upcoming arrivals to past visits." active="reservations">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Reservation</th>
                    <th class="px-4 py-3 font-semibold">Stay</th>
                    <th class="px-4 py-3 font-semibold">Room</th>
                    <th class="px-4 py-3 font-semibold">Total</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reservations as $reservation)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-blue-700">{{ $reservation->reservation_number }}</td>
                        <td class="px-4 py-3 text-slate-700">
                            <span class="block">{{ $reservation->check_in->format('M j, Y') }}</span>
                            <span class="block text-xs text-slate-400">until {{ $reservation->check_out->format('M j, Y') }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $reservation->rooms->pluck('room_number')->join(', ') ?: '—' }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-700">${{ number_format((float) $reservation->total, 2) }}</td>
                        <td class="px-4 py-3"><x-status-badge :label="str_replace('_', ' ', $reservation->status)" :tone="$statusTones[$reservation->status] ?? 'slate'" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('guest.reservations.show', $reservation) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">No reservations are linked to your profile yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $reservations->links() }}</div>
</x-portal-page-header>
