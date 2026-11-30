<x-page-header eyebrow="Guest directory" title="Guests" description="Profiles, contact details and stay history for every Anna Hotel guest." active="guests">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/70 px-4 py-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Guest profiles</h2>
                <p class="text-xs text-slate-500">{{ $guests->total() }} guests on file</p>
            </div>
            <a href="{{ route('guests.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">New guest</a>
        </div>

        <form method="GET" action="{{ route('guests.index') }}" class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search name, email or phone" class="min-w-64 flex-1 rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Search</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Guest</th>
                        <th class="px-4 py-3 font-semibold">Contact</th>
                        <th class="px-4 py-3 font-semibold">Nationality</th>
                        <th class="px-4 py-3 font-semibold">Stays</th>
                        <th class="px-4 py-3 font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($guests as $guest)
                        <tr class="hover:bg-blue-50/40">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900">{{ $guest->first_name }} {{ $guest->last_name }}</span>
                                <span class="block text-xs text-slate-500">{{ $guest->id_document ?? 'No ID on file' }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $guest->email ?? '—' }}
                                <span class="block text-xs text-slate-500">{{ $guest->phone ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $guest->nationality ?? '—' }}</td>
                            <td class="px-4 py-3"><x-status-badge :label="$guest->reservations_count" tone="blue" /></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('guests.show', $guest) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">No guests match this search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-4">{{ $guests->links() }}</div>
</x-page-header>
