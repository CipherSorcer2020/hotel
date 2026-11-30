<?php

namespace App\Http\Controllers;

use App\Models\GuestRequest;
use App\Models\Guests;
use App\Models\Invoice;
use App\Models\Reservations;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestPortalController extends Controller
{
    /** @var list<string> */
    private const CATEGORIES = ['housekeeping', 'maintenance', 'front_desk'];

    /** @var list<string> */
    private const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /**
     * Show the guest's stay overview.
     */
    public function index(Request $request): View
    {
        $guest = $this->currentGuest($request);

        $reservations = $this->reservationsFor($guest)
            ->with(['rooms.roomType', 'invoice'])
            ->orderByDesc('check_in')
            ->get();

        $current = $reservations->first(
            fn (Reservations $reservation): bool => $reservation->status === 'checked_in'
        );

        $upcoming = $reservations
            ->filter(fn (Reservations $reservation): bool => in_array($reservation->status, ['pending', 'confirmed'], true)
                && $reservation->check_in->greaterThanOrEqualTo(today()))
            ->sortBy('check_in')
            ->take(3);

        $history = $reservations
            ->filter(fn (Reservations $reservation): bool => in_array($reservation->status, ['checked_out', 'cancelled', 'no_show'], true))
            ->sortByDesc('check_in')
            ->take(3);

        $balance = $reservations->sum(function (Reservations $reservation): float {
            return $reservation->invoice ? max(0, (float) $reservation->invoice->amount_due) : 0.0;
        });

        return view('guest.portal.index', [
            'guest' => $guest,
            'current' => $current,
            'upcoming' => $upcoming,
            'history' => $history,
            'balance' => $balance,
            'activeRequests' => GuestRequest::where('guest_id', $guest->id)
                ->whereIn('status', ['open', 'in_progress'])
                ->count(),
        ]);
    }

    /**
     * List only the guest's own reservations.
     */
    public function reservations(Request $request): View
    {
        $guest = $this->currentGuest($request);

        return view('guest.portal.reservations', [
            'guest' => $guest,
            'reservations' => $this->reservationsFor($guest)
                ->with(['rooms.roomType', 'invoice'])
                ->orderByDesc('check_in')
                ->paginate(10),
        ]);
    }

    /**
     * Show one reservation that belongs to the signed-in guest.
     */
    public function reservation(Request $request, Reservations $reservation): View
    {
        $guest = $this->currentGuest($request);

        $reservation = $this->reservationsFor($guest)
            ->whereKey($reservation->id)
            ->with(['rooms.roomType', 'rooms.floor', 'invoice.items', 'invoice.payments'])
            ->firstOrFail();

        return view('guest.portal.reservation', [
            'guest' => $guest,
            'reservation' => $reservation,
        ]);
    }

    /**
     * List invoices for the guest's own reservations.
     */
    public function invoices(Request $request): View
    {
        $guest = $this->currentGuest($request);

        $reservationIds = $this->reservationsFor($guest)->pluck('id');

        return view('guest.portal.invoices', [
            'guest' => $guest,
            'invoices' => Invoice::query()
                ->whereIn('reservation_id', $reservationIds)
                ->with(['reservation.guests', 'reservation.rooms'])
                ->latest('issued_at')
                ->paginate(10),
        ]);
    }

    /**
     * Show one invoice that belongs to the signed-in guest.
     */
    public function invoice(Request $request, Invoice $invoice): View
    {
        $guest = $this->currentGuest($request);

        abort_unless(
            $this->reservationsFor($guest)->whereKey($invoice->reservation_id)->exists(),
            404
        );

        $invoice->load([
            'reservation.guests',
            'reservation.rooms.roomType',
            'items',
            'payments',
        ]);

        return view('guest.portal.invoice', [
            'guest' => $guest,
            'invoice' => $invoice,
        ]);
    }

    /**
     * List the guest's service requests and the request form.
     */
    public function requests(Request $request): View
    {
        $guest = $this->currentGuest($request);

        return view('guest.portal.requests', [
            'guest' => $guest,
            'currentReservation' => $this->reservationsFor($guest)
                ->where('status', 'checked_in')
                ->with('rooms')
                ->latest('check_in')
                ->first(),
            'requests' => GuestRequest::where('guest_id', $guest->id)
                ->with(['reservation', 'room'])
                ->latest()
                ->paginate(10),
            'categories' => self::CATEGORIES,
            'priorities' => self::PRIORITIES,
        ]);
    }

    /**
     * Send a service request to the front desk for the guest's active room.
     */
    public function storeRequest(Request $request): RedirectResponse
    {
        $guest = $this->currentGuest($request);

        $validated = $request->validate([
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(self::PRIORITIES)],
        ]);

        $reservation = $this->reservationsFor($guest)
            ->where('status', 'checked_in')
            ->with('rooms')
            ->latest('check_in')
            ->first();

        $room = $reservation?->rooms->first();

        if ($reservation === null || $room === null) {
            return back()->withInput()->withErrors([
                'stay' => 'Requests can only be sent during an active stay with an assigned room.',
            ]);
        }

        $guestRequest = GuestRequest::create($validated + [
            'guest_id' => $guest->id,
            'reservation_id' => $reservation->id,
            'room_id' => $room->id,
            'status' => 'open',
        ]);

        $this->audit(
            $request,
            'guest_request.created',
            'GuestRequest',
            $guestRequest->id,
            "Guest request submitted for room {$room->room_number}: {$guestRequest->title}"
        );

        return back()->with('status', 'Your request has been sent to the front desk.');
    }

    /**
     * Get the profile linked to this guest account.
     */
    private function currentGuest(Request $request): Guests
    {
        $guest = $request->user()?->guest;

        abort_unless($guest !== null, 403, 'This account has no linked guest profile.');

        return $guest;
    }

    /**
     * Scope every lookup to reservations where this guest is a registered guest.
     */
    private function reservationsFor(Guests $guest): Builder
    {
        return Reservations::query()
            ->whereHas('guests', function (Builder $query) use ($guest): void {
                $query->where('guests.id', $guest->id);
            });
    }
}
