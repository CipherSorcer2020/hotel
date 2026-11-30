<x-page-header eyebrow="Guest directory" title="Register guest" description="Add a new guest profile before creating their reservation." active="guests">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
            {{ $errors->first() }}
        </div>
    @endif

    @include('guests.partials.form', [
        'guest' => $guest,
        'action' => route('guests.store'),
        'method' => 'POST',
    ])
</x-page-header>
