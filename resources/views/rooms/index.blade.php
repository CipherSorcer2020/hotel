@php
    $page = match ($mode) {
        'housekeeping' => [
            'eyebrow' => 'Housekeeping workspace',
            'heading' => 'Rooms to turn around',
            'description' => 'Rooms waiting for housekeeping. Switch the status filter to check other rooms.',
            'active' => 'housekeeping',
            'focus_status' => 'cleaning',
        ],
        'maintenance' => [
            'eyebrow' => 'Maintenance workspace',
            'heading' => 'Rooms needing attention',
            'description' => 'Rooms out of service or waiting on a repair. Switch the status filter to see the rest.',
            'active' => 'maintenance',
            'focus_status' => 'maintenance',
        ],
        default => [
            'eyebrow' => 'Front desk workspace',
            'heading' => 'Room availability',
            'description' => 'Live occupancy for the selected stay dates, including reserved and checked-in guests.',
            'active' => 'front',
            'focus_status' => 'available',
        ],
    };

    $labels = [
        'available' => 'Available',
        'reserved' => 'Reserved',
        'occupied' => 'Occupied',
        'cleaning' => 'Cleaning',
        'maintenance' => 'Maintenance',
        'out_of_order' => 'Out of order',
    ];

    $badges = [
        'available' => 'bg-emerald-100 text-emerald-700 ring-emerald-600/20',
        'reserved' => 'bg-yellow-100 text-yellow-800 ring-yellow-600/20',
        'occupied' => 'bg-blue-100 text-blue-700 ring-blue-600/20',
        'cleaning' => 'bg-blue-50 text-blue-700 ring-blue-300',
        'maintenance' => 'bg-orange-100 text-orange-700 ring-orange-600/20',
        'out_of_order' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];

    $reservationLabels = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'checked_in' => 'Checked in',
    ];
@endphp

<x-hotel-shell :title="$page['heading']" :active="$page['active']">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 via-blue-600 to-emerald-500 px-6 py-8 text-white shadow-xl shadow-blue-200/50 sm:px-8">
        <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-yellow-400/25 blur-2xl"></div>
        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-yellow-400 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-950">
                    {{ $page['eyebrow'] }}
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">{{ $page['heading'] }}</h1>
                <p class="mt-2 text-sm text-blue-50">
                    {{ $page['description'] }}
                    Showing {{ $checkIn->format('M j, Y') }} – {{ $checkOut->format('M j, Y') }}.
                </p>
            </div>
            <div class="shrink-0 rounded-2xl border border-white/25 bg-white/15 px-6 py-4 backdrop-blur">
                <span class="block text-4xl font-bold tabular-nums">{{ $counts[$page['focus_status']] }}</span>
                <span class="text-xs font-semibold uppercase tracking-wider text-blue-50">{{ $labels[$page['focus_status']] }} now</span>
            </div>
        </div>
    </section>

    <div class="mt-4 flex flex-wrap items-center gap-2">
        @if ($mode === 'front')
            <a href="{{ route('reservations.index') }}" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Reservations</a>
            <a href="{{ route('guests.index') }}" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Guests</a>
            <a href="{{ route('invoices.index') }}" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Billing</a>
        @elseif ($mode === 'housekeeping')
            <a href="{{ route('housekeeping-tasks.index') }}" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Task board</a>
            <a href="{{ route('housekeeping-tasks.create') }}" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-500">New task</a>
        @else
            <a href="{{ route('maintenance-requests.index') }}" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Request board</a>
            <a href="{{ route('maintenance-requests.create') }}" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-500">Report issue</a>
        @endif
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($statuses as $statusOption)
            <a href="{{ route($mode === 'front' ? 'rooms.index' : 'rooms.'.$mode, ['check_in' => $checkIn->toDateString(), 'check_out' => $checkOut->toDateString(), 'status' => $statusOption]) }}"
               class="rounded-xl border bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md {{ $status === $statusOption ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
                <span class="block text-xs font-medium text-slate-500">{{ $labels[$statusOption] }}</span>
                <span class="mt-1 block text-2xl font-bold tabular-nums text-slate-900">{{ $counts[$statusOption] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route($mode === 'front' ? 'rooms.index' : 'rooms.'.$mode) }}" class="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-4 sm:items-end">
        <div>
            <label for="check_in" class="mb-1 block text-xs font-semibold text-slate-600">Check-in</label>
            <input type="date" id="check_in" name="check_in" value="{{ $checkIn->toDateString() }}" required
                   class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="check_out" class="mb-1 block text-xs font-semibold text-slate-600">Check-out</label>
            <input type="date" id="check_out" name="check_out" value="{{ $checkOut->toDateString() }}" required
                   class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label for="status" class="mb-1 block text-xs font-semibold text-slate-600">Status</label>
            <select id="status" name="status" class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All statuses</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ $labels[$statusOption] }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="h-[38px] rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500 focus:ring-2 focus:ring-blue-300">
            Check availability
        </button>
    </form>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 px-4 py-3">
            <h2 class="text-sm font-bold text-slate-800">
                Rooms
                <span class="font-normal text-slate-400">({{ $rooms->count() }} of {{ $counts->sum() }})</span>
            </h2>
            @if ($status)
                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $labels[$status] }}</span>
            @endif
        </div>

        @if ($rooms->isEmpty())
            <div class="px-4 py-12 text-center">
                <p class="text-sm font-semibold text-slate-700">No rooms match these filters.</p>
                <p class="mt-1 text-xs text-slate-500">Try another date range or choose “All statuses”.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Room</th>
                            <th class="px-4 py-3 font-semibold">Type</th>
                            <th class="px-4 py-3 font-semibold">Floor</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            @if ($mode === 'front')
                                <th class="px-4 py-3 font-semibold">Guest</th>
                                <th class="px-4 py-3 font-semibold">Reservation</th>
                                <th class="px-4 py-3 font-semibold">Stay</th>
                            @else
                                <th class="px-4 py-3 font-semibold">Notes</th>
                                <th class="px-4 py-3 font-semibold">Updated</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rooms as $entry)
                            @php
                                $room = $entry['room'];
                                $reservation = $entry['reservation'];
                                $guest = $entry['guest'];
                                $status = $entry['status'];
                            @endphp
                            <tr class="transition hover:bg-blue-50/40">
                                <td class="px-4 py-3 font-bold tabular-nums text-slate-900">{{ $room->room_number }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $room->roomType?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-500">Floor {{ $room->floor?->floor_number ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $badges[$status] }}">
                                        {{ $labels[$status] }}
                                    </span>
                                </td>
                                @if ($mode === 'front')
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $guest ? $guest->first_name.' '.$guest->last_name : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($reservation)
                                            <a href="{{ route('reservations.show', $reservation) }}" class="font-mono text-xs font-semibold text-blue-700 hover:text-blue-900">{{ $reservation->reservation_number }}</a>
                                            <span class="block text-xs text-slate-500">{{ $reservationLabels[$reservation->status] ?? $reservation->status }}</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                        @if ($reservation)
                                            {{ $reservation->check_in->format('M j') }} – {{ $reservation->check_out->format('M j') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                @else
                                    <td class="max-w-xs px-4 py-3 text-slate-500">{{ $room->notes ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $room->updated_at->diffForHumans() }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-hotel-shell>
