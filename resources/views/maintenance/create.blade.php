<x-page-header eyebrow="Maintenance workspace" title="Report an issue" description="Log a repair request and optionally assign a technician." active="requests">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('maintenance-requests.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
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

        <div class="sm:col-span-2">
            <x-input-label for="title" :value="'Issue title'" />
            <x-text-input id="title" name="title" class="mt-1.5 block w-full" :value="old('title')" placeholder="AC not cooling" required />
            <x-input-error :messages="$errors->get('title')" class="mt-1" />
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
            <x-input-label for="estimated_cost" :value="'Estimated cost (optional)'" />
            <x-text-input id="estimated_cost" name="estimated_cost" type="number" step="0.01" min="0" class="mt-1.5 block w-full" :value="old('estimated_cost')" placeholder="0.00" />
            <x-input-error :messages="$errors->get('estimated_cost')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="assigned_to" :value="'Assign to'" />
            <select id="assigned_to" name="assigned_to" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Leave unassigned</option>
                @foreach ($technicians as $technician)
                    <option value="{{ $technician->id }}" @selected(old('assigned_to') == $technician->id)>{{ $technician->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('assigned_to')" class="mt-1" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="description" :value="'Description'" />
            <textarea id="description" name="description" rows="3" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('description') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </div>

        <div class="flex items-center gap-3 sm:col-span-2">
            <x-primary-button>Report issue</x-primary-button>
            <a href="{{ route('maintenance-requests.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Cancel</a>
        </div>
    </form>
</x-page-header>
