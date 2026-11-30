<?php

namespace Database\Seeders;

use App\Models\Floor;
use App\Models\Guests;
use App\Models\HousekeepingTask;
use App\Models\Invoice;
use App\Models\InvoiceItems;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HotelDemoSeeder extends Seeder
{
    /**
     * Seed a realistic Anna Hotel snapshot with dates relative to today.
     */
    public function run(): void
    {
        $floors = $this->seedFloors();
        $roomTypes = $this->seedRoomTypes();
        $rooms = $this->seedRooms($floors, $roomTypes);
        $guests = $this->seedGuests();
        $reservations = $this->seedReservations($rooms, $guests);
        $this->seedGuestAccounts($guests);
        $users = User::query()->whereIn('role', ['receptionist', 'housekeeper', 'maintenance'])
            ->get()
            ->keyBy('role');

        $this->seedHousekeepingTasks($rooms, $users->get('housekeeper')?->id);
        $this->seedMaintenanceRequests($rooms, $users->get('maintenance')?->id, $users->get('receptionist')?->id);
        $this->seedBilling($reservations, $users->get('receptionist')?->id);
    }

    /**
     * @return array<int, int>
     */
    private function seedFloors(): array
    {
        foreach ([1 => 'Ground floor', 2 => 'First floor', 3 => 'Second floor', 4 => 'Third floor', 5 => 'Fourth floor', 6 => 'Fifth floor'] as $number => $name) {
            Floor::firstOrCreate(
                ['floor_number' => $number],
                ['name' => $name]
            );
        }

        return Floor::query()->pluck('id', 'floor_number')->all();
    }

    /**
     * @return array<string, int>
     */
    private function seedRoomTypes(): array
    {
        foreach ([
            'Standard Queen' => ['capacity' => 2, 'base_price' => 120, 'description' => 'Queen bed, city view and work desk.'],
            'Deluxe King' => ['capacity' => 2, 'base_price' => 175, 'description' => 'King bed, workspace and private balcony.'],
            'Family Room' => ['capacity' => 4, 'base_price' => 210, 'description' => 'Two beds, sleeps up to four guests.'],
            'Executive Suite' => ['capacity' => 3, 'base_price' => 320, 'description' => 'Separate lounge and executive floor access.'],
            'Accessible Queen' => ['capacity' => 2, 'base_price' => 145, 'description' => 'Step-free access with accessible bathroom.'],
            'Penthouse Suite' => ['capacity' => 4, 'base_price' => 520, 'description' => 'Top-floor suite with panoramic terrace.'],
        ] as $name => $details) {
            RoomType::firstOrCreate(['name' => $name], $details);
        }

        return RoomType::query()->pluck('id', 'name')->all();
    }

    /**
     * @param  array<int, int>  $floors
     * @param  array<string, int>  $roomTypes
     * @return array<string, Rooms>
     */
    private function seedRooms(array $floors, array $roomTypes): array
    {
        $typePattern = [
            'Standard Queen',
            'Deluxe King',
            'Deluxe King',
            'Family Room',
            'Standard Queen',
            'Accessible Queen',
            'Executive Suite',
            'Penthouse Suite',
        ];

        $statusOverrides = [
            '101' => 'occupied',
            '107' => 'occupied',
            '202' => 'occupied',
            '203' => 'cleaning',
            '204' => 'cleaning',
            '207' => 'occupied',
            '301' => 'maintenance',
            '302' => 'occupied',
            '303' => 'occupied',
            '501' => 'occupied',
            '601' => 'cleaning',
            '605' => 'out_of_order',
        ];

        foreach (range(1, 6) as $floorNumber) {
            foreach (range(1, 8) as $roomIndex) {
                $roomNumber = (string) ($floorNumber * 100 + $roomIndex);
                $typeName = $typePattern[$roomIndex - 1];

                Rooms::firstOrCreate(
                    ['room_number' => $roomNumber],
                    [
                        'room_type_id' => $roomTypes[$typeName],
                        'floor_id' => $floors[$floorNumber],
                        'status' => $statusOverrides[$roomNumber] ?? 'available',
                    ]
                )->update([
                    'room_type_id' => $roomTypes[$typeName],
                    'floor_id' => $floors[$floorNumber],
                    'status' => $statusOverrides[$roomNumber] ?? 'available',
                ]);
            }
        }

        return Rooms::query()->with('roomType')->get()->keyBy('room_number')->all();
    }

    /**
     * @return array<string, int>
     */
    private function seedGuests(): array
    {
        foreach ([
            ['emily.carter@example.com', 'Emily', 'Carter', 'US'],
            ['daniel.reyes@example.com', 'Daniel', 'Reyes', 'US'],
            ['sofia.nguyen@example.com', 'Sofia', 'Nguyen', 'VN'],
            ['marcus.bell@example.com', 'Marcus', 'Bell', 'GB'],
            ['olivia.brown@example.com', 'Olivia', 'Brown', 'US'],
            ['noah.patel@example.com', 'Noah', 'Patel', 'IN'],
            ['ava.thompson@example.com', 'Ava', 'Thompson', 'CA'],
            ['liam.wilson@example.com', 'Liam', 'Wilson', 'IE'],
            ['mia.anderson@example.com', 'Mia', 'Anderson', 'SE'],
            ['ethan.clark@example.com', 'Ethan', 'Clark', 'US'],
            ['isabella.martinez@example.com', 'Isabella', 'Martinez', 'ES'],
            ['james.taylor@example.com', 'James', 'Taylor', 'AU'],
            ['chloe.harris@example.com', 'Chloe', 'Harris', 'GB'],
            ['henry.walker@example.com', 'Henry', 'Walker', 'US'],
            ['amelia.scott@example.com', 'Amelia', 'Scott', 'NZ'],
            ['lucas.young@example.com', 'Lucas', 'Young', 'FR'],
            ['grace.hall@example.com', 'Grace', 'Hall', 'DE'],
            ['emma.allen@example.com', 'Emma', 'Allen', 'US'],
        ] as [$email, $firstName, $lastName, $nationality]) {
            Guests::firstOrCreate(
                ['email' => $email],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => '+1 555 '.fake()->unique()->numerify('####'),
                    'nationality' => $nationality,
                    'id_document' => 'PASS-'.fake()->unique()->numerify('######'),
                ]
            );
        }

        return Guests::query()->pluck('id', 'email')->all();
    }

    /**
     * Create demo guest portal accounts for guests with reservations.
     *
     * @param  array<string, int>  $guests
     */
    private function seedGuestAccounts(array $guests): void
    {
        foreach ([
            'emily.carter@example.com' => 'Emily Carter',
            'daniel.reyes@example.com' => 'Daniel Reyes',
            'sofia.nguyen@example.com' => 'Sofia Nguyen',
            'marcus.bell@example.com' => 'Marcus Bell',
        ] as $email => $name) {
            if (! isset($guests[$email])) {
                continue;
            }

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('Guest@12345'),
                    'role' => 'guest',
                    'guest_id' => $guests[$email],
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @param  array<string, Rooms>  $rooms
     * @param  array<string, int>  $guests
     * @return array<string, Reservations>
     */
    private function seedReservations(array $rooms, array $guests): array
    {
        $reservationData = [
            ['RES-1001', '101', 'emily.carter@example.com', 'checked_in', -1, 2, 2, 'Quiet room away from the lift.'],
            ['RES-1002', '102', 'daniel.reyes@example.com', 'confirmed', 0, 3, 2, 'Late arrival around 22:00.'],
            ['RES-1003', '103', 'sofia.nguyen@example.com', 'pending', 1, 5, 1, null],
            ['RES-1004', '104', 'olivia.brown@example.com', 'checked_out', -9, -6, 2, null],
            ['RES-1005', '105', 'noah.patel@example.com', 'cancelled', 0, 2, 1, 'Cancelled by guest.'],
            ['RES-1006', '106', 'marcus.bell@example.com', 'confirmed', 30, 34, 3, 'Connecting room requested.'],
            ['RES-1007', '107', 'emily.carter@example.com', 'checked_in', -2, 1, 1, 'Extra pillows requested.'],
            ['RES-1008', '201', 'ava.thompson@example.com', 'confirmed', 2, 4, 2, null],
            ['RES-1009', '202', 'liam.wilson@example.com', 'checked_in', -3, 0, 2, 'Early departure expected.'],
            ['RES-1010', '203', 'mia.anderson@example.com', 'pending', 4, 6, 2, null],
            ['RES-1011', '204', 'ethan.clark@example.com', 'checked_out', -6, -4, 3, null],
            ['RES-1012', '205', 'isabella.martinez@example.com', 'no_show', -1, 1, 2, null],
            ['RES-1013', '206', 'james.taylor@example.com', 'confirmed', 7, 10, 2, 'High floor preferred.'],
            ['RES-1014', '207', 'chloe.harris@example.com', 'checked_in', -1, 3, 2, null],
            ['RES-1015', '208', 'henry.walker@example.com', 'cancelled', 3, 5, 1, null],
            ['RES-1016', '301', 'amelia.scott@example.com', 'confirmed', 12, 15, 2, 'Suite for anniversary.'],
            ['RES-1017', '302', 'lucas.young@example.com', 'checked_in', -4, 1, 3, null],
            ['RES-1018', '303', 'grace.hall@example.com', 'checked_in', -1, 4, 2, 'Airport transfer arranged.'],
            ['RES-1019', '304', 'daniel.reyes@example.com', 'confirmed', 5, 8, 3, null],
            ['RES-1020', '401', 'emma.allen@example.com', 'pending', 9, 11, 2, null],
            ['RES-1021', '402', 'noah.patel@example.com', 'checked_out', -15, -12, 1, null],
            ['RES-1022', '501', 'olivia.brown@example.com', 'checked_in', -2, 2, 2, null],
            ['RES-1023', '601', 'liam.wilson@example.com', 'confirmed', 14, 17, 3, 'Penthouse booking.'],
            ['RES-1024', '602', 'sofia.nguyen@example.com', 'checked_out', -20, -17, 2, null],
        ];

        foreach ($reservationData as [$number, $roomNumber, $email, $status, $checkInOffset, $checkOutOffset, $guestsCount, $requests]) {
            $room = $rooms[$roomNumber];
            $checkIn = today()->addDays($checkInOffset)->setTime(14, 0);
            $checkOut = today()->addDays($checkOutOffset)->setTime(11, 0);
            $nights = max(1, $checkOut->diffInDays($checkIn));
            $subtotal = (float) $room->roomType->base_price * $nights;
            $tax = round($subtotal * 0.12, 2);
            $discount = $status === 'cancelled' ? 0 : 10;
            $total = round($subtotal + $tax - $discount, 2);

            $reservation = Reservations::updateOrCreate(
                ['reservation_number' => $number],
                [
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'status' => $status,
                    'guests_count' => $guestsCount,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'discount' => $discount,
                    'total' => $total,
                    'special_requests' => $requests,
                ]
            );

            $reservation->rooms()->sync([
                $room->id => ['price_per_night' => $room->roomType->base_price],
            ]);
            $reservation->guests()->sync([
                $guests[$email] => ['is_primary' => true],
            ]);
        }

        return Reservations::query()->pluck('id', 'reservation_number')->all();
    }

    /**
     * @param  array<string, Rooms>  $rooms
     */
    private function seedHousekeepingTasks(array $rooms, ?int $housekeeperId): void
    {
        foreach ([
            ['203', 'checkout_cleaning', 'pending', 'normal', 'Room needs full turnover before arrival.', null],
            ['204', 'checkout_cleaning', 'in_progress', 'high', 'Guest left late; linen change in progress.', now()->subHour()],
            ['601', 'regular_cleaning', 'pending', 'normal', 'Prepare penthouse for inspection.', null],
            ['104', 'checkout_cleaning', 'completed', 'low', 'Turnover finished and room inspected.', now()->subDays(5)],
            ['303', 'regular_cleaning', 'completed', 'normal', 'Mid-stay refresh completed.', now()->subDays(2)],
        ] as [$roomNumber, $taskType, $status, $priority, $notes, $startedAt]) {
            HousekeepingTask::updateOrCreate(
                [
                    'room_id' => $rooms[$roomNumber]->id,
                    'notes' => $notes,
                ],
                [
                    'assigned_to' => $housekeeperId,
                    'task_type' => $taskType,
                    'status' => $status,
                    'priority' => $priority,
                    'started_at' => $startedAt,
                    'completed_at' => $status === 'completed' ? now()->subDays(1) : null,
                ]
            );
        }
    }

    /**
     * @param  array<string, Rooms>  $rooms
     */
    private function seedMaintenanceRequests(array $rooms, ?int $maintenanceId, ?int $reporterId): void
    {
        foreach ([
            ['301', 'AC not cooling', 'Air conditioning only blows warm air.', 'high', 'open', null],
            ['605', 'Leaking bathroom tap', 'Water drips continuously from the basin tap.', 'urgent', 'in_progress', null],
            ['602', 'Broken bedside lamp', 'Lamp switched and bulb replaced.', 'low', 'resolved', now()->subDays(3)],
            ['402', 'Window latch loose', 'Latch does not hold the window fully closed.', 'normal', 'open', null],
        ] as [$roomNumber, $title, $description, $priority, $status, $resolvedAt]) {
            MaintenanceRequest::updateOrCreate(
                [
                    'room_id' => $rooms[$roomNumber]->id,
                    'title' => $title,
                ],
                [
                    'reported_by' => $reporterId,
                    'assigned_to' => $maintenanceId,
                    'description' => $description,
                    'priority' => $priority,
                    'status' => $status,
                    'estimated_cost' => $priority === 'urgent' ? 180 : 75,
                    'actual_cost' => $status === 'resolved' ? 45 : null,
                    'resolved_at' => $resolvedAt,
                    'resolution_notes' => $status === 'resolved' ? 'Replaced faulty bulb and tested the fitting.' : null,
                ]
            );
        }
    }

    /**
     * @param  array<string, int>  $reservations
     */
    private function seedBilling(array $reservations, ?int $receptionistId): void
    {
        $invoiceNumber = 2001;

        foreach ($reservations as $number => $reservationId) {
            $reservation = Reservations::findOrFail($reservationId);

            if (! in_array($reservation->status, ['checked_in', 'checked_out'], true)) {
                continue;
            }

            $invoice = Invoice::updateOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'invoice_number' => 'INV-'.$invoiceNumber,
                    'issued_at' => $reservation->check_out->toDateString(),
                    'status' => 'issued',
                    'subtotal' => $reservation->subtotal,
                    'tax' => $reservation->tax,
                    'discount' => $reservation->discount,
                    'total' => $reservation->total,
                    'amount_paid' => 0,
                    'amount_due' => $reservation->total,
                ]
            );

            InvoiceItems::updateOrCreate(
                [
                    'invoice_id' => $invoice->id,
                    'description' => 'Room charge',
                ],
                [
                    'quantity' => 1,
                    'unit_price' => $reservation->subtotal,
                    'subtotal' => $reservation->subtotal,
                    'tax' => $reservation->tax,
                    'total' => $reservation->subtotal + $reservation->tax - $reservation->discount,
                ]
            );

            $paymentAmount = $reservation->status === 'checked_out'
                ? $reservation->total
                : round($reservation->total * 0.4, 2);

            Payment::updateOrCreate(
                ['transaction_reference' => 'TXN-'.substr((string) $number, -4).'-1'],
                [
                    'reservation_id' => $reservation->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $paymentAmount,
                    'method' => $reservation->status === 'checked_out' ? 'card' : 'cash',
                    'status' => 'completed',
                    'received_by' => $receptionistId,
                    'paid_at' => $reservation->status === 'checked_out' ? $reservation->check_out : now()->subDay(),
                    'notes' => $reservation->status === 'checked_out' ? 'Settled at checkout.' : 'Deposit received at check-in.',
                ]
            );

            $amountPaid = Payment::where('invoice_id', $invoice->id)
                ->where('status', 'completed')
                ->sum('amount');

            $invoice->update([
                'amount_paid' => $amountPaid,
                'amount_due' => max(0, $reservation->total - $amountPaid),
                'status' => $amountPaid >= $reservation->total ? 'paid' : 'partially_paid',
            ]);

            $invoiceNumber++;
        }
    }
}
