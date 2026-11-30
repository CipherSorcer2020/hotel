@php
    $statusTones = [
        'draft' => 'slate',
        'issued' => 'blue',
        'paid' => 'emerald',
        'partially_paid' => 'yellow',
        'cancelled' => 'red',
    ];
@endphp

<x-portal-page-header eyebrow="Billing" title="Your bills" description="Charges, recorded payments and any remaining balance for your stays." active="invoices">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Invoice</th>
                    <th class="px-4 py-3 font-semibold">Booking</th>
                    <th class="px-4 py-3 font-semibold">Total</th>
                    <th class="px-4 py-3 font-semibold">Paid</th>
                    <th class="px-4 py-3 font-semibold">Balance</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-blue-700">{{ $invoice->invoice_number }}</td>
                        <td class="px-4 py-3 text-slate-700">
                            <span class="font-mono text-xs">{{ $invoice->reservation?->reservation_number }}</span>
                            <span class="block text-xs text-slate-400">{{ $invoice->issued_at->format('M j, Y') }}</span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-700">${{ number_format((float) $invoice->total, 2) }}</td>
                        <td class="px-4 py-3 font-semibold text-emerald-700">${{ number_format((float) $invoice->amount_paid, 2) }}</td>
                        <td class="px-4 py-3 font-semibold {{ (float) $invoice->amount_due > 0 ? 'text-yellow-700' : 'text-emerald-700' }}">${{ number_format((float) $invoice->amount_due, 2) }}</td>
                        <td class="px-4 py-3"><x-status-badge :label="str_replace('_', ' ', $invoice->status)" :tone="$statusTones[$invoice->status] ?? 'slate'" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('guest.invoices.show', $invoice) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">No invoices are linked to your stays yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $invoices->links() }}</div>

    <p class="mt-4 text-xs text-slate-500">Payments can be made at the front desk. Staff updates appear here after they are recorded.</p>
</x-portal-page-header>
