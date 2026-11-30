<x-page-header eyebrow="Billing" title="Record payment" description="Apply a payment to {{ $invoice->invoice_number }} and update its balance." active="billing">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-4 rounded-xl border border-blue-100 bg-blue-50 p-4">
        <span class="block text-xs font-semibold uppercase tracking-wide text-blue-700">Amount due</span>
        <span class="mt-1 block text-2xl font-bold text-blue-950">${{ number_format((float) $invoice->amount_due, 2) }}</span>
        <span class="text-xs text-blue-700">Invoice {{ $invoice->invoice_number }} · {{ $invoice->reservation?->guests->first()?->first_name }} {{ $invoice->reservation?->guests->first()?->last_name }}</span>
    </div>

    <form method="POST" action="{{ route('payments.store', $invoice) }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
        @csrf

        <div>
            <x-input-label for="amount" :value="'Amount'" />
            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1.5 block w-full" :value="old('amount', $invoice->amount_due)" required />
            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="method" :value="'Payment method'" />
            <select id="method" name="method" class="mt-1.5 w-full rounded-lg border-blue-200 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                @foreach ($methods as $method)
                    <option value="{{ $method }}" @selected(old('method', 'card') === $method)>{{ str_replace('_', ' ', ucfirst($method)) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('method')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="transaction_reference" :value="'Transaction reference (optional)'" />
            <x-text-input id="transaction_reference" name="transaction_reference" class="mt-1.5 block w-full" :value="old('transaction_reference')" placeholder="TXN-1001-1" />
            <x-input-error :messages="$errors->get('transaction_reference')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="notes" :value="'Notes (optional)'" />
            <x-text-input id="notes" name="notes" class="mt-1.5 block w-full" :value="old('notes')" />
            <x-input-error :messages="$errors->get('notes')" class="mt-1" />
        </div>

        <div class="flex items-center gap-3 sm:col-span-2">
            <x-primary-button>Record payment</x-primary-button>
            <a href="{{ route('invoices.show', $invoice) }}" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Cancel</a>
        </div>
    </form>
</x-page-header>
