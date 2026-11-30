@php
    $statusTones = [
        'open' => 'yellow',
        'in_progress' => 'blue',
        'resolved' => 'emerald',
        'cancelled' => 'slate',
    ];
    $categoryLabels = [
        'housekeeping' => 'Housekeeping',
        'maintenance' => 'Maintenance',
        'front_desk' => 'Front desk',
    ];
@endphp

<x-page-header eyebrow="Front desk workspace" title="Guest requests" description="Requests sent from the guest portal, with status and staff notes." active="guest-requests">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="block text-xs font-medium text-slate-500">Active</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums text-yellow-700">{{ $counts['active'] }}</span>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="block text-xs font-medium text-slate-500">Resolved</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums text-emerald-700">{{ $counts['resolved'] }}</span>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="block text-xs font-medium text-slate-500">All requests</span>
            <span class="mt-1 block text-2xl font-bold tabular-nums text-slate-900">{{ $counts['all'] }}</span>
        </div>
    </div>

    <form method="GET" action="{{ route('guest-requests.index') }}" class="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3 sm:items-end">
        <div>
            <label for="status" class="mb-1 block text-xs font-semibold text-slate-600">Status</label>
            <select id="status" name="status" class="w-full rounded-lg border-blue-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="active" @selected($status === 'active')>Active</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ ucfirst(str_replace('_', ' ', $statusOption)) }}</option>
                @endforeach
                <option value="" @selected($status === '')>All</option>
            </select>
        </div>
        <div>
            <label for="category" class="mb-1 block text-xs font-semibold text-slate-600">Category</label>
            <select id="category" name="category" class="w-full rounded-lg border-blue-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All categories</option>
                @foreach ($categories as $categoryOption)
                    <option value="{{ $categoryOption }}" @selected($category === $categoryOption)>{{ $categoryLabels[$categoryOption] }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="h-[38px] rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-500">Filter</button>
    </form>

    <div class="mt-6 space-y-4">
        @forelse ($requests as $item)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">{{ $item->title }}</h2>
                            <x-status-badge :label="str_replace('_', ' ', $item->status)" :tone="$statusTones[$item->status] ?? 'slate'" />
                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $categoryLabels[$item->category] ?? $item->category }}</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">{{ $item->description }}</p>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ $item->guest?->first_name }} {{ $item->guest?->last_name }}
                            · Room {{ $item->room?->room_number ?? '—' }}
                            · Booking {{ $item->reservation?->reservation_number ?? '—' }}
                            · {{ $item->created_at->format('M j, Y g:i A') }}
                            · {{ ucfirst($item->priority) }} priority
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('guest-requests.update', $item) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[160px_1fr_auto] sm:items-end">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status-{{ $item->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Update status</label>
                        <select id="status-{{ $item->id }}" name="status" class="w-full rounded-lg border-blue-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                            @foreach ($statuses as $statusOption)
                                <option value="{{ $statusOption }}" @selected($item->status === $statusOption)>{{ ucfirst(str_replace('_', ' ', $statusOption)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="notes-{{ $item->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Staff note</label>
                        <input id="notes-{{ $item->id }}" name="staff_notes" type="text" maxlength="2000" value="{{ $item->staff_notes }}" placeholder="Add a note for the guest..."
                               class="w-full rounded-lg border-blue-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <button type="submit" class="h-[38px] rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-500">Save</button>
                </form>
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                No guest requests match this filter.
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $requests->links() }}</div>
</x-page-header>
