<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /** @var list<string> */
    private const METHODS = ['cash', 'card', 'bank_transfer', 'online'];

    /**
     * Show the payment form for an invoice.
     */
    public function create(Invoice $invoice): View
    {
        return view('payments.create', [
            'invoice' => $invoice->load('reservation.guests'),
            'methods' => self::METHODS,
        ]);
    }

    /**
     * Record a payment and refresh the invoice balance.
     */
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        if ((float) $invoice->amount_due <= 0) {
            return back()->withErrors(['amount' => 'This invoice is already settled.']);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(self::METHODS)],
            'transaction_reference' => ['nullable', 'string', 'max:80', Rule::unique('payments', 'transaction_reference')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payment = Payment::create($validated + [
            'reservation_id' => $invoice->reservation_id,
            'invoice_id' => $invoice->id,
            'status' => 'completed',
            'received_by' => $request->user()?->id,
            'paid_at' => now(),
        ]);

        $this->refreshInvoice($invoice->fresh());

        $this->audit(
            $request,
            'payment.recorded',
            'Payment',
            $payment->id,
            "Recorded {$validated['method']} payment of {$validated['amount']} for {$invoice->invoice_number}"
        );

        return redirect()->route('invoices.show', $invoice)->with('status', 'Payment recorded.');
    }
}
