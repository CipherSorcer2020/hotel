<x-page-header eyebrow="Front desk" title="New reservation" description="Assign a guest and room, then confirm the stay dates and rate." active="reservations">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('reservations.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-2">
        @csrf

        <div>
            <x-input-label for="guest_id" :value="'Primary guest'" />
            <select id="guest_id" name="guest_id" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                <option value="">Select a guest</option>
                @foreach ($guests as $guest)
                    <option value="{{ $guest->id }}" @selected(old('guest_id', $guestId) == $guest->id)>{{ $guest->first_name }} {{ $guest->last_name }} — {{ $guest->email ?? $guest->phone }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('guest_id')" class="mt-1" />
            <a href="{{ route('guests.create') }}" class="mt-1 inline-block text-xs font-semibold text-blue-600 hover:text-blue-800">+ Register a new guest</a>
        </div>

        <div>
            <x-input-label for="room_id" :value="'Room'" />
            <select id="room_id" name="room_id" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                <option value="">Select a room</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(old('room_id', $roomId) == $room->id)>
                        {{ $room->room_number }} · {{ $room->roomType?->name }} · Floor {{ $room->floor?->floor_number }} · ${{ number_format((float) ($room->roomType?->base_price ?? 0), 2) }}/night · {{ str_replace('_', ' ', $room->status) }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('room_id')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="check_in" :value="'Check-in'" />
            <x-text-input id="check_in" name="check_in" type="date" class="mt-1.5 block w-full" :value="old('check_in', today()->toDateString())" required />
            <x-input-error :messages="$errors->get('check_in')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="check_out" :value="'Check-out'" />
            <x-text-input id="check_out" name="check_out" type="date" class="mt-1.5 block w-full" :value="old('check_out', today()->addDays(2)->toDateString())" required />
            <x-input-error :messages="$errors->get('check_out')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="guests_count" :value="'Number of guests'" />
            <x-text-input id="guests_count" name="guests_count" type="number" min="1" max="8" class="mt-1.5 block w-full" :value="old('guests_count', 1)" required />
            <x-input-error :messages="$errors->get('guests_count')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="status" :value="'Booking status'" />
            <select id="status" name="status" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="pending" @selected(old('status') === 'pending')>Pending</option>
                <option value="confirmed" @selected(old('status', 'confirmed') === 'confirmed')>Confirmed</option>
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1" />
        </div>

        <div class="lg:col-span-2">
            <x-input-label for="special_requests" :value="'Special requests'" />
            <textarea id="special_requests" name="special_requests" rows="3" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Late arrival, quiet room, extra pillows...">{{ old('special_requests') }}</textarea>
            <x-input-error :messages="$errors->get('special_requests')" class="mt-1" />
        </div>

        <div class="flex items-center gap-3 lg:col-span-2">
            <x-primary-button>Create reservation</x-primary-button>
            <a href="{{ route('reservations.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Cancel</a>
            <p class="ml-auto text-xs text-slate-500">Rate is calculated from the room type (12% tax added automatically).</p>
        </div>
    </form>
</x-page-header>
