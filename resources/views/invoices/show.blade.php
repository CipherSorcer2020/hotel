@php
    $statusTones = [
        'draft' => 'slate',
        'issued' => 'blue',
        'paid' => 'emerald',
        'partially_paid' => 'yellow',
        'cancelled' => 'red',
    ];
@endphp

<x-page-header eyebrow="Billing" title="{{ $invoice->invoice_number }}" description="Charges, payments and remaining balance for this stay." active="billing">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-status-badge :label="str_replace('_', ' ', $invoice->status)" :tone="$statusTones[$invoice->status] ?? 'slate'" />
        <span class="text-sm text-slate-500">Booking <span class="font-mono font-semibold text-blue-700">{{ $invoice->reservation?->reservation_number }}</span></span>
        @if ((float) $invoice->amount_due > 0)
            <a href="{{ route('payments.create', $invoice) }}" class="ml-auto rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Record payment</a>
        @endif
        <a href="{{ route('invoices.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Back to billing</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Guest</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $invoice->reservation?->guests->first()?->first_name }} {{ $invoice->reservation?->guests->first()?->last_name }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Room</span>
            <p class="mt-1 font-semibold text-slate-900">{{ $invoice->reservation?->rooms->pluck('room_number')->join(', ') ?: '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Paid</span>
            <p class="mt-1 font-semibold text-emerald-700">${{ number_format((float) $invoice->amount_paid, 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="text-xs uppercase tracking-wide text-slate-400">Balance</span>
            <p class="mt-1 font-semibold {{ (float) $invoice->amount_due > 0 ? 'text-yellow-700' : 'text-emerald-700' }}">${{ number_format((float) $invoice->amount_due, 2) }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3">
                <h2 class="text-sm font-bold text-slate-800">Line items</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="text-xs uppercase text-slate-500">
                    <tr><th class="px-4 py-2 font-semibold">Description</th><th class="px-4 py-2 font-semibold">Qty</th><th class="px-4 py-2 font-semibold">Total</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoice->items as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ $item->description }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-700">${{ number_format((float) $item->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No line items.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-50 text-sm">
                    <tr><td colspan="2" class="px-4 py-2 text-right text-slate-500">Subtotal / tax</td><td class="px-4 py-2">${{ number_format((float) $invoice->subtotal, 2) }} / ${{ number_format((float) $invoice->tax, 2) }}</td></tr>
                    <tr><td colspan="2" class="px-4 py-2 text-right font-semibold">Invoice total</td><td class="px-4 py-2 font-bold">${{ number_format((float) $invoice->total, 2) }}</td></tr>
                </tfoot>
            </table>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3">
                <h2 class="text-sm font-bold text-slate-800">Payments</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($invoice->payments as $payment)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">${{ number_format((float) $payment->amount, 2) }} · {{ str_replace('_', ' ', $payment->method) }}</p>
                            <p class="text-xs text-slate-500">{{ $payment->paid_at?->format('M j, Y g:i A') ?? 'Pending' }} · {{ $payment->receivedBy?->name ?? 'Unknown' }}</p>
                        </div>
                        <span class="font-mono text-xs text-slate-500">{{ $payment->transaction_reference ?? '—' }}</span>
                    </div>
                @empty
                    <p class="px-4 py-10 text-center text-sm text-slate-500">No payments recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-page-header>
