<x-page-header eyebrow="Guest directory" title="Edit guest" description="Update contact details and travel documents for {{ $guest->first_name }} {{ $guest->last_name }}." active="guests">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            {{ $errors->first() }}
        </div>
    @endif

    @include('guests.partials.form', [
        'guest' => $guest,
        'action' => route('guests.update', $guest),
        'method' => 'PUT',
    ])
</x-page-header>
