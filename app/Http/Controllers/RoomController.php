<?php

namespace App\Http\Controllers;

use App\Models\Guests;
use App\Models\Reservations;
use App\Models\Rooms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    /** @var list<string> */
    private const ACTIVE_RESERVATION_STATUSES = ['pending', 'confirmed', 'checked_in'];

    /** @var list<string> */
    private const DISPLAY_STATUSES = ['available', 'reserved', 'occupied', 'cleaning', 'maintenance', 'out_of_order'];

    /**
     * Front desk board: every room and its live status.
     */
    public function index(Request $request): View
    {
        return $this->board($request, 'front');
    }

    /**
     * Housekeeping focus: rooms waiting to be turned around.
     */
    public function housekeeping(Request $request): View
    {
        return $this->board($request, 'housekeeping');
    }

    /**
     * Maintenance focus: rooms that need a fix before they can be sold.
     */
    public function maintenance(Request $request): View
    {
        return $this->board($request, 'maintenance');
    }

    private function board(Request $request, string $mode): View
    {
        $defaultStatus = match ($mode) {
            'housekeeping' => 'cleaning',
            'maintenance' => 'maintenance',
            default => null,
        };

        if ($defaultStatus !== null && ! $request->has('status')) {
            $request->merge(['status' => $defaultStatus]);
        }

        $request->merge([
            'check_in' => $request->input('check_in') ?: Carbon::today()->toDateString(),
            'check_out' => $request->input('check_out') ?: Carbon::tomorrow()->toDateString(),
        ]);

        $validated = $request->validate([
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'status' => ['nullable', Rule::in(self::DISPLAY_STATUSES)],
        ]);

        $checkIn = Carbon::parse($validated['check_in'])->startOfDay();
        $checkOut = Carbon::parse($validated['check_out'])->endOfDay();

        $roomStatuses = Rooms::query()
            ->with([
                'roomType',
                'floor',
                'reservations' => function ($query) use ($checkIn, $checkOut): void {
                    $query->whereIn('status', self::ACTIVE_RESERVATION_STATUSES)
                        ->where('check_in', '<=', $checkOut)
                        ->where('check_out', '>=', $checkIn)
                        ->with('guests');
                },
            ])
            ->orderBy('room_number')
            ->get()
            ->map(function (Rooms $room): array {
                $reservation = $this->activeReservation($room);

                return [
                    'room' => $room,
                    'status' => $this->resolveStatus($room, $reservation),
                    'reservation' => $reservation,
                    'guest' => $this->primaryGuest($reservation),
                ];
            });

        $counts = collect(self::DISPLAY_STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => $roomStatuses->where('status', $status)->count()]);

        $status = $validated['status'] ?? null;

        return view('rooms.index', [
            'mode' => $mode,
            'rooms' => $roomStatuses->when($status, fn ($collection) => $collection->where('status', $status)),
            'counts' => $counts,
            'status' => $status,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'statuses' => self::DISPLAY_STATUSES,
        ]);
    }

    private function activeReservation(Rooms $room): ?Reservations
    {
        return $room->reservations
            ->sortBy(fn (Reservations $reservation): array => [
                $reservation->status === 'checked_in' ? 0 : 1,
                $reservation->check_in->timestamp,
            ])
            ->first();
    }

    private function resolveStatus(Rooms $room, ?Reservations $reservation): string
    {
        if ($reservation?->status === 'checked_in' || $room->status === 'occupied') {
            return 'occupied';
        }

        return $reservation !== null ? 'reserved' : $room->status;
    }

    private function primaryGuest(?Reservations $reservation): ?Guests
    {
        if ($reservation === null) {
            return null;
        }

        return $reservation->guests->firstWhere('pivot.is_primary', true)
            ?? $reservation->guests->first();
    }
}
