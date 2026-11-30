@php
    $statusTones = [
        'open' => 'yellow',
        'assigned' => 'blue',
        'in_progress' => 'emerald',
        'resolved' => 'slate',
        'closed' => 'slate',
        'cancelled' => 'red',
    ];
    $priorityTones = [
        'low' => 'slate',
        'normal' => 'blue',
        'high' => 'orange',
        'urgent' => 'red',
    ];
@endphp

<x-page-header eyebrow="Maintenance workspace" title="Repair requests" description="Issues reported across the property and the technicians working on them." active="requests">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-4 grid grid-cols-3 gap-3">
        <a href="{{ route('rooms.maintenance', ['status' => 'active']) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === 'active' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
            <span class="block text-xs text-slate-500">Active</span><span class="mt-1 block text-2xl font-bold">{{ $counts['active'] }}</span>
        </a>
        <a href="{{ route('rooms.maintenance', ['status' => 'resolved']) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === 'resolved' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
            <span class="block text-xs text-slate-500">Resolved</span><span class="mt-1 block text-2xl font-bold">{{ $counts['resolved'] }}</span>
        </a>
        <a href="{{ route('rooms.maintenance', ['status' => 'all']) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === 'all' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
            <span class="block text-xs text-slate-500">All requests</span><span class="mt-1 block text-2xl font-bold">{{ $counts['all'] }}</span>
        </a>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/70 px-4 py-3">
            <h2 class="text-sm font-bold text-slate-800">Request board</h2>
            <a href="{{ route('maintenance-requests.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">Report issue</a>
        </div>

        <form method="GET" action="{{ route('rooms.maintenance') }}" class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
            <select name="status" class="rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="active" @selected($status === 'active')>Active requests</option>
                <option value="all" @selected($status === 'all')>All statuses</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ str_replace('_', ' ', ucfirst($statusOption)) }}</option>
                @endforeach
            </select>
            <select name="priority" class="rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All priorities</option>
                @foreach ($priorities as $priorityOption)
                    <option value="{{ $priorityOption }}" @selected($priority === $priorityOption)>{{ ucfirst($priorityOption) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
        </form>

        <div class="divide-y divide-slate-100">
            @forelse ($requests as $request)
                <div class="px-4 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $request->title }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Room {{ $request->room?->room_number ?? 'Property-wide' }}
                                · Reported by {{ $request->reportedBy?->name ?? 'Unknown' }}
                            </p>
                            <p class="mt-2 text-sm text-slate-600">{{ $request->description }}</p>
                            @if ($request->resolution_notes)
                                <p class="mt-2 rounded-lg bg-emerald-50 p-2 text-xs text-emerald-800">Resolution: {{ $request->resolution_notes }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status-badge :label="str_replace('_', ' ', $request->priority)" :tone="$priorityTones[$request->priority] ?? 'slate'" />
                            <x-status-badge :label="str_replace('_', ' ', $request->status)" :tone="$statusTones[$request->status] ?? 'slate'" />
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-500">Technician:</span>
                        @if ($request->assignedTo)
                            <span class="text-xs font-semibold text-slate-700">{{ $request->assignedTo->name }}</span>
                        @else
                            <span class="text-xs text-slate-400">Unassigned</span>
                        @endif

                        @if (! in_array($request->status, ['resolved', 'closed', 'cancelled'], true))
                            <form method="POST" action="{{ route('maintenance-requests.assign', $request) }}" class="ml-auto flex items-center gap-2">
                                @csrf
                                <select name="assigned_to" class="rounded-lg border-blue-200 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                    <option value="">Assign to...</option>
                                    @foreach ($technicians as $technician)
                                        <option value="{{ $technician->id }}">{{ $technician->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Assign</button>
                            </form>

                            @if (in_array($request->status, ['open', 'assigned'], true))
                                <form method="POST" action="{{ route('maintenance-requests.start', $request) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">Start</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('maintenance-requests.resolve', $request) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="number" step="0.01" min="0" name="actual_cost" placeholder="Cost" class="w-20 rounded-lg border-blue-200 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <input type="text" name="resolution_notes" placeholder="Resolution note" class="w-40 rounded-lg border-blue-200 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-500">Resolve</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('maintenance-requests.cancel', $request) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-500 hover:border-red-200 hover:text-red-600">Cancel</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-slate-500">No maintenance requests match these filters.</p>
            @endforelse
        </div>
    </section>

    <div class="mt-4">{{ $requests->links() }}</div>
</x-page-header>
