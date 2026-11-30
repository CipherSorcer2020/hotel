<form method="POST" action="{{ $action }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="first_name" :value="'First name'" />
        <x-text-input id="first_name" name="first_name" class="mt-1.5 block w-full" :value="old('first_name', $guest->first_name)" required />
        <x-input-error :messages="$errors->get('first_name')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="last_name" :value="'Last name'" />
        <x-text-input id="last_name" name="last_name" class="mt-1.5 block w-full" :value="old('last_name', $guest->last_name)" required />
        <x-input-error :messages="$errors->get('last_name')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="email" :value="'Email address'" />
        <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $guest->email)" />
        <x-input-error :messages="$errors->get('email')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="phone" :value="'Phone'" />
        <x-text-input id="phone" name="phone" class="mt-1.5 block w-full" :value="old('phone', $guest->phone)" placeholder="+1 555 0100" />
        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="nationality" :value="'Nationality (2 letters)'" />
        <x-text-input id="nationality" name="nationality" class="mt-1.5 block w-full" :value="old('nationality', $guest->nationality)" maxlength="2" placeholder="US" />
        <x-input-error :messages="$errors->get('nationality')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="id_document" :value="'ID document'" />
        <x-text-input id="id_document" name="id_document" class="mt-1.5 block w-full" :value="old('id_document', $guest->id_document)" placeholder="PASS-123456" />
        <x-input-error :messages="$errors->get('id_document')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="date_of_birth" :value="'Date of birth'" />
        <x-text-input id="date_of_birth" name="date_of_birth" type="date" class="mt-1.5 block w-full" :value="old('date_of_birth', $guest->date_of_birth?->toDateString())" />
        <x-input-error :messages="$errors->get('date_of_birth')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="address" :value="'Address'" />
        <x-text-input id="address" name="address" class="mt-1.5 block w-full" :value="old('address', $guest->address)" />
        <x-input-error :messages="$errors->get('address')" class="mt-1" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="notes" :value="'Notes'" />
        <textarea id="notes" name="notes" rows="3" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $guest->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
    </div>

    <div class="flex items-center gap-3 sm:col-span-2">
        <x-primary-button>{{ $method === 'POST' ? 'Create guest' : 'Save changes' }}</x-primary-button>
        <a href="{{ route('guests.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Cancel</a>
    </div>
</form>
