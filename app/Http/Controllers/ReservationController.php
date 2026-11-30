<?php

namespace App\Http\Controllers;

use App\Models\Guests;
use App\Models\HousekeepingTask;
use App\Models\Invoice;
use App\Models\InvoiceItems;
use App\Models\Reservations;
use App\Models\Rooms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    /** @var list<string> */
    private const STATUSES = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'];

    /**
     * Display the reservation ledger.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $reservations = Reservations::query()
            ->with(['guests', 'rooms.roomType', 'invoice'])
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('reservation_number', 'like', "%{$search}%")
                        ->orWhereHas('guests', fn ($query) => $query
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%"));
                });
            })
            ->latest('check_in')
            ->paginate(15)
            ->withQueryString();

        $counts = collect(self::STATUSES)
            ->mapWithKeys(fn (string $value): array => [$value => Reservations::where('status', $value)->count()]);

        return view('reservations.index', [
            'reservations' => $reservations,
            'statuses' => self::STATUSES,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    /**
     * Show the booking form.
     */
    public function create(Request $request): View
    {
        return view('reservations.create', [
            'guests' => Guests::orderBy('first_name')->orderBy('last_name')->get(),
            'rooms' => Rooms::with(['roomType', 'floor'])->orderBy('room_number')->get(),
            'guestId' => $request->query('guest_id'),
            'roomId' => $request->query('room_id'),
        ]);
    }

    /**
     * Create a reservation and assign its primary guest and room.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guest_id' => ['required', Rule::exists('guests', 'id')],
            'room_id' => ['required', Rule::exists('rooms', 'id')],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests_count' => ['required', 'integer', 'min:1', 'max:8'],
            'status' => ['required', Rule::in(['pending', 'confirmed'])],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ]);

        $room = Rooms::with('roomType')->findOrFail($validated['room_id']);

        if ($validated['guests_count'] > $room->roomType->capacity) {
            return back()->withInput()->withErrors([
                'guests_count' => "{$room->roomType->name} sleeps up to {$room->roomType->capacity} guests.",
            ]);
        }

        $checkIn = Carbon::parse($validated['check_in'])->startOfDay();
        $checkOut = Carbon::parse($validated['check_out'])->startOfDay();

        $overlaps = Reservations::whereHas('rooms', fn ($query) => $query->where('rooms.id', $room->id))
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->where('check_in', '<=', $checkOut->copy()->setTime(23, 59, 59))
            ->where('check_out', '>=', $checkIn)
            ->exists();

        if ($overlaps) {
            return back()->withInput()->withErrors([
                'room_id' => 'This room already has an active reservation for those dates.',
            ]);
        }

        [$subtotal, $tax, $total] = $this->priceStay($room, $checkIn, $checkOut);

        $reservation = DB::transaction(function () use ($request, $validated, $room, $checkIn, $checkOut, $subtotal, $tax, $total): Reservations {
            $reservation = Reservations::create([
                'reservation_number' => $this->nextReference('RES', 'reservations', 'reservation_number'),
                'check_in' => $checkIn->copy()->setTime(14, 0),
                'check_out' => $checkOut->copy()->setTime(11, 0),
                'status' => $validated['status'],
                'guests_count' => $validated['guests_count'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => 0,
                'total' => $total,
                'special_requests' => $validated['special_requests'] ?? null,
            ]);

            $reservation->rooms()->attach($room->id, ['price_per_night' => $room->roomType->base_price]);
            $reservation->guests()->attach($validated['guest_id'], ['is_primary' => true]);

            $this->audit(
                $request,
                'reservation.created',
                'Reservations',
                $reservation->id,
                "Created {$reservation->reservation_number}"
            );

            return $reservation;
        });

        return redirect()->route('reservations.show', $reservation)->with('status', 'Reservation created.');
    }

    /**
     * Display one reservation with its guest, room and billing summary.
     */
    public function show(Reservations $reservation): View
    {
        $reservation->load([
            'guests',
            'rooms.roomType',
            'rooms.floor',
            'invoice.items',
            'invoice.payments',
        ]);

        return view('reservations.show', ['reservation' => $reservation]);
    }

    /**
     * Check a guest in and mark the room occupied.
     */
    public function checkIn(Request $request, Reservations $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors(['reservation' => 'Only pending or confirmed reservations can be checked in.']);
        }

        $room = $reservation->rooms()->first();

        if ($room === null) {
            return back()->withErrors(['reservation' => 'This reservation has no assigned room.']);
        }

        if (in_array($room->status, ['cleaning', 'maintenance', 'out_of_order'], true)) {
            return back()->withErrors([
                'reservation' => "Room {$room->room_number} is not ready ({$room->status}).",
            ]);
        }

        DB::transaction(function () use ($request, $reservation, $room): void {
            $reservation->update(['status' => 'checked_in']);
            $room->update(['status' => 'occupied']);
            $this->ensureInvoice($reservation);

            $this->audit(
                $request,
                'reservation.checked_in',
                'Reservations',
                $reservation->id,
                "Checked in {$reservation->reservation_number} in room {$room->room_number}"
            );
        });

        return back()->with('status', 'Guest checked in. Room is now occupied.');
    }

    /**
     * Check a guest out, release the room to cleaning and create a task.
     */
    public function checkOut(Request $request, Reservations $reservation): RedirectResponse
    {
        if ($reservation->status !== 'checked_in') {
            return back()->withErrors(['reservation' => 'Only checked-in reservations can be checked out.']);
        }

        DB::transaction(function () use ($request, $reservation): void {
            $reservation->update(['status' => 'checked_out']);

            foreach ($reservation->rooms as $room) {
                $room->update(['status' => 'cleaning']);

                HousekeepingTask::create([
                    'room_id' => $room->id,
                    'assigned_to' => null,
                    'task_type' => 'checkout_cleaning',
                    'status' => 'pending',
                    'priority' => 'normal',
                    'notes' => "Checkout turnover for {$reservation->reservation_number}.",
                ]);
            }

            $this->ensureInvoice($reservation);

            $this->audit(
                $request,
                'reservation.checked_out',
                'Reservations',
                $reservation->id,
                "Checked out {$reservation->reservation_number}; housekeeping task created"
            );
        });

        return back()->with('status', 'Guest checked out. Housekeeping has been notified.');
    }

    /**
     * Cancel a reservation that has not started.
     */
    public function cancel(Request $request, Reservations $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors(['reservation' => 'This reservation can no longer be cancelled.']);
        }

        $reservation->update(['status' => 'cancelled']);

        $this->audit(
            $request,
            'reservation.cancelled',
            'Reservations',
            $reservation->id,
            "Cancelled {$reservation->reservation_number}"
        );

        return back()->with('status', 'Reservation cancelled.');
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function priceStay(Rooms $room, Carbon $checkIn, Carbon $checkOut): array
    {
        $nights = max(1, $checkIn->diffInDays($checkOut));
        $subtotal = (float) $room->roomType->base_price * $nights;
        $tax = round($subtotal * 0.12, 2);

        return [$subtotal, $tax, round($subtotal + $tax, 2)];
    }

    /**
     * Make sure a checked-in guest has an invoice and room charge.
     */
    private function ensureInvoice(Reservations $reservation): Invoice
    {
        $invoice = Invoice::firstOrCreate(
            ['reservation_id' => $reservation->id],
            [
                'invoice_number' => $this->nextReference('INV', 'invoices', 'invoice_number', 2001),
                'issued_at' => today(),
                'status' => 'issued',
                'subtotal' => $reservation->subtotal,
                'tax' => $reservation->tax,
                'discount' => $reservation->discount,
                'total' => $reservation->total,
                'amount_paid' => 0,
                'amount_due' => $reservation->total,
            ]
        );

        $invoice->update([
            'issued_at' => today(),
            'subtotal' => $reservation->subtotal,
            'tax' => $reservation->tax,
            'discount' => $reservation->discount,
            'total' => $reservation->total,
        ]);

        InvoiceItems::firstOrCreate(
            [
                'invoice_id' => $invoice->id,
                'description' => 'Room charge',
            ],
            [
                'quantity' => 1,
                'unit_price' => $reservation->subtotal,
                'subtotal' => $reservation->subtotal,
                'tax' => $reservation->tax,
                'total' => $reservation->total,
            ]
        );

        $this->refreshInvoice($invoice);

        return $invoice;
    }
}
