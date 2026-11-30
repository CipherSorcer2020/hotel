@php
    $statusTones = [
        'draft' => 'slate',
        'issued' => 'blue',
        'paid' => 'emerald',
        'partially_paid' => 'yellow',
        'cancelled' => 'red',
    ];
@endphp

<x-page-header eyebrow="Front desk" title="Billing" description="Invoices and outstanding balances across checked-in and completed stays." active="billing">
    <div class="mb-4 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
        <span class="block text-xs font-semibold uppercase tracking-wide text-yellow-700">Outstanding balance</span>
        <span class="mt-1 block text-2xl font-bold text-yellow-900">${{ number_format((float) $outstanding, 2) }}</span>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3">
            <h2 class="text-sm font-bold text-slate-800">Invoices</h2>
        </div>

        <form method="GET" action="{{ route('invoices.index') }}" class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search invoice, booking or guest" class="min-w-56 flex-1 rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <select name="status" class="rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All statuses</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ str_replace('_', ' ', ucfirst($statusOption)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Invoice</th>
                        <th class="px-4 py-3 font-semibold">Guest</th>
                        <th class="px-4 py-3 font-semibold">Issued</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Total</th>
                        <th class="px-4 py-3 font-semibold">Balance</th>
                        <th class="px-4 py-3 font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-blue-50/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-blue-700">{{ $invoice->invoice_number }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $invoice->reservation?->guests->first()?->first_name }} {{ $invoice->reservation?->guests->first()?->last_name }}
                                <span class="block font-mono text-xs text-slate-500">{{ $invoice->reservation?->reservation_number }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $invoice->issued_at->format('M j, Y') }}</td>
                            <td class="px-4 py-3"><x-status-badge :label="str_replace('_', ' ', $invoice->status)" :tone="$statusTones[$invoice->status] ?? 'slate'" /></td>
                            <td class="px-4 py-3 font-semibold text-slate-700">${{ number_format((float) $invoice->total, 2) }}</td>
                            <td class="px-4 py-3 font-semibold {{ (float) $invoice->amount_due > 0 ? 'text-yellow-700' : 'text-emerald-700' }}">${{ number_format((float) $invoice->amount_due, 2) }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('invoices.show', $invoice) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">No invoices match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-4">{{ $invoices->links() }}</div>
</x-page-header>
