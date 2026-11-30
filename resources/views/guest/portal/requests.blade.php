@php
    $categoryLabels = [
        'housekeeping' => 'Housekeeping',
        'maintenance' => 'Maintenance',
        'front_desk' => 'Front desk',
    ];
    $statusTones = [
        'open' => 'yellow',
        'in_progress' => 'blue',
        'resolved' => 'emerald',
        'cancelled' => 'slate',
    ];
@endphp

<x-portal-page-header eyebrow="Requests" title="Service requests" description="Tell us what you need during your stay and follow our response here." active="requests">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800">Send a request</h2>
            @if ($currentReservation)
                <p class="mt-1 text-xs text-slate-500">
                    Room {{ $currentReservation->rooms->pluck('room_number')->join(', ') ?: '—' }}
                    · Booking {{ $currentReservation->reservation_number }}
                </p>

                <form method="POST" action="{{ route('guest.requests.store') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="category" class="mb-1 block text-xs font-semibold text-slate-600">What is it about?</label>
                        <select id="category" name="category" class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $categoryLabels[$category] }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category')" class="mt-2" />
                    </div>

                    <div>
                        <label for="priority" class="mb-1 block text-xs font-semibold text-slate-600">Priority</label>
                        <select id="priority" name="priority" class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('priority')" class="mt-2" />
                    </div>

                    <div>
                        <label for="title" class="mb-1 block text-xs font-semibold text-slate-600">Short title</label>
                        <input id="title" name="title" type="text" maxlength="120" value="{{ old('title') }}" placeholder="Extra towels, please" required
                               class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div>
                        <label for="description" class="mb-1 block text-xs font-semibold text-slate-600">Details</label>
                        <textarea id="description" name="description" rows="4" maxlength="2000" placeholder="Tell the team what you need..." required
                                  class="w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
                        Send to front desk
                    </button>
                </form>
            @else
                <div class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                    Requests are available while you are checked in. Once your room is assigned, you can send requests here.
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3">
                <h2 class="text-sm font-bold text-slate-800">Your requests</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($requests as $item)
                    <div class="px-4 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-800">{{ $item->title }}</span>
                            <x-status-badge :label="str_replace('_', ' ', $item->status)" :tone="$statusTones[$item->status] ?? 'slate'" />
                            <span class="ml-auto text-xs text-slate-400">{{ $item->created_at->format('M j, Y g:i A') }}</span>
                        </div>
                        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $categoryLabels[$item->category] ?? $item->category }}</p>
                        <p class="mt-2 text-sm text-slate-600">{{ $item->description }}</p>
                        <div class="mt-2 flex flex-wrap gap-3 text-xs text-slate-500">
                            <span>Room {{ $item->room?->room_number ?? '—' }}</span>
                            <span>Priority {{ ucfirst($item->priority) }}</span>
                            @if ($item->staff_notes)
                                <span class="text-emerald-700">Front desk: {{ $item->staff_notes }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-4 py-10 text-center text-sm text-slate-500">You have not sent any requests yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mt-4">{{ $requests->links() }}</div>
</x-portal-page-header>
