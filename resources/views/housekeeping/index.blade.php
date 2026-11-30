@php
    $statusTones = [
        'pending' => 'yellow',
        'assigned' => 'blue',
        'in_progress' => 'emerald',
        'completed' => 'slate',
        'cancelled' => 'red',
    ];
    $priorityTones = [
        'low' => 'slate',
        'normal' => 'blue',
        'high' => 'orange',
        'urgent' => 'red',
    ];
@endphp

<x-page-header eyebrow="Housekeeping workspace" title="Room tasks" description="Turnovers, deep cleans and inspections assigned to the housekeeping team." active="tasks">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-4 grid grid-cols-3 gap-3">
        <a href="{{ route('rooms.housekeeping', ['status' => 'active']) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === 'active' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
            <span class="block text-xs text-slate-500">Active</span><span class="mt-1 block text-2xl font-bold">{{ $counts['active'] }}</span>
        </a>
        <a href="{{ route('rooms.housekeeping', ['status' => 'completed']) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === 'completed' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
            <span class="block text-xs text-slate-500">Completed</span><span class="mt-1 block text-2xl font-bold">{{ $counts['completed'] }}</span>
        </a>
        <a href="{{ route('rooms.housekeeping', ['status' => 'all']) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === 'all' ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }}">
            <span class="block text-xs text-slate-500">All tasks</span><span class="mt-1 block text-2xl font-bold">{{ $counts['all'] }}</span>
        </a>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/70 px-4 py-3">
            <h2 class="text-sm font-bold text-slate-800">Task board</h2>
            <a href="{{ route('housekeeping-tasks.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">New task</a>
        </div>

        <form method="GET" action="{{ route('rooms.housekeeping') }}" class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
            <select name="status" class="rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="active" @selected($status === 'active')>Active tasks</option>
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
            @forelse ($tasks as $task)
                <div class="px-4 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">
                                Room {{ $task->room?->room_number ?? '—' }}
                                <span class="ml-2 text-sm font-normal text-slate-500">{{ $task->room?->roomType?->name }}</span>
                            </p>
                            <p class="mt-1 text-xs text-slate-500">{{ str_replace('_', ' ', $task->task_type) }} · Floor {{ $task->room?->floor?->floor_number ?? '—' }}</p>
                            @if ($task->notes)
                                <p class="mt-2 text-sm text-slate-600">{{ $task->notes }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status-badge :label="str_replace('_', ' ', $task->priority)" :tone="$priorityTones[$task->priority] ?? 'slate'" />
                            <x-status-badge :label="str_replace('_', ' ', $task->status)" :tone="$statusTones[$task->status] ?? 'slate'" />
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-500">Assigned to:</span>
                        @if ($task->assignedTo)
                            <span class="text-xs font-semibold text-slate-700">{{ $task->assignedTo->name }}</span>
                        @else
                            <span class="text-xs text-slate-400">Unassigned</span>
                        @endif

                        @if (! in_array($task->status, ['completed', 'cancelled'], true))
                            <form method="POST" action="{{ route('housekeeping-tasks.assign', $task) }}" class="ml-auto flex items-center gap-2">
                                @csrf
                                <select name="assigned_to" class="rounded-lg border-blue-200 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                    <option value="">Assign to...</option>
                                    @foreach ($housekeepers as $housekeeper)
                                        <option value="{{ $housekeeper->id }}">{{ $housekeeper->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Assign</button>
                            </form>

                            @if (in_array($task->status, ['pending', 'assigned'], true))
                                <form method="POST" action="{{ route('housekeeping-tasks.start', $task) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">Start</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('housekeeping-tasks.complete', $task) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-500">Complete</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('housekeeping-tasks.cancel', $task) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-500 hover:border-red-200 hover:text-red-600">Cancel</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-slate-500">No housekeeping tasks match these filters.</p>
            @endforelse
        </div>
    </section>

    <div class="mt-4">{{ $tasks->links() }}</div>
</x-page-header>
