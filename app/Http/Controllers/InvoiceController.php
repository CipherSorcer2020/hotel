<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /** @var list<string> */
    private const STATUSES = ['draft', 'issued', 'paid', 'partially_paid', 'cancelled'];

    /**
     * Display the billing ledger.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $invoices = Invoice::query()
            ->with(['reservation.guests', 'payments'])
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('reservation', fn ($query) => $query
                            ->where('reservation_number', 'like', "%{$search}%")
                            ->orWhereHas('guests', fn ($query) => $query
                                ->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")));
                });
            })
            ->latest('issued_at')
            ->paginate(15)
            ->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
            'statuses' => self::STATUSES,
            'status' => $status,
            'search' => $search,
            'outstanding' => Invoice::whereNotIn('status', ['paid', 'cancelled'])->sum('amount_due'),
        ]);
    }

    /**
     * Display one invoice with its line items and payments.
     */
    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'reservation.guests',
            'reservation.rooms.roomType',
            'items',
            'payments.receivedBy',
        ]);

        return view('invoices.show', ['invoice' => $invoice]);
    }
}
