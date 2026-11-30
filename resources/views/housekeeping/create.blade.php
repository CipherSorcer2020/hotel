<x-page-header eyebrow="Housekeeping workspace" title="New task" description="Create a cleaning or inspection task for a specific room." active="tasks">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('housekeeping-tasks.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
        @csrf

        <div class="sm:col-span-2">
            <x-input-label for="room_id" :value="'Room'" />
            <select id="room_id" name="room_id" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                <option value="">Select a room</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>
                        {{ $room->room_number }} · {{ $room->roomType?->name }} · {{ str_replace('_', ' ', $room->status) }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('room_id')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="task_type" :value="'Task type'" />
            <select id="task_type" name="task_type" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                @foreach ($taskTypes as $taskType)
                    <option value="{{ $taskType }}" @selected(old('task_type', 'regular_cleaning') === $taskType)>{{ str_replace('_', ' ', ucfirst($taskType)) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('task_type')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="priority" :value="'Priority'" />
            <select id="priority" name="priority" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('priority')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="assigned_to" :value="'Assign to'" />
            <select id="assigned_to" name="assigned_to" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Leave unassigned</option>
                @foreach ($housekeepers as $housekeeper)
                    <option value="{{ $housekeeper->id }}" @selected(old('assigned_to') == $housekeeper->id)>{{ $housekeeper->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('assigned_to')" class="mt-1" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="notes" :value="'Notes'" />
            <textarea id="notes" name="notes" rows="3" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-1" />
        </div>

        <div class="flex items-center gap-3 sm:col-span-2">
            <x-primary-button>Create task</x-primary-button>
            <a href="{{ route('housekeeping-tasks.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Cancel</a>
        </div>
    </form>
</x-page-header>
