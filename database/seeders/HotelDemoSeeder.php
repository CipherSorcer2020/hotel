<?php

namespace Database\Seeders;

use App\Models\Floor;
use App\Models\Guests;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

class HotelDemoSeeder extends Seeder
{
    /**
     * Seed a small, realistic front-desk snapshot with dates relative to today.
     */
    public function run(): void
    {
        foreach ([1 => 'Ground floor', 2 => 'First floor', 3 => 'Second floor'] as $number => $name) {
            Floor::firstOrCreate(
                ['floor_number' => $number],
                ['name' => $name]
            );
        }

        foreach ([
            'Standard Queen' => ['capacity' => 2, 'base_price' => 120, 'description' => 'Queen bed, city view.'],
            'Deluxe King' => ['capacity' => 2, 'base_price' => 175, 'description' => 'King bed, workspace and balcony.'],
            'Family Room' => ['capacity' => 4, 'base_price' => 210, 'description' => 'Two beds, sleeps up to four.'],
            'Executive Suite' => ['capacity' => 3, 'base_price' => 320, 'description' => 'Separate living area and lounge access.'],
        ] as $name => $details) {
            RoomType::firstOrCreate(['name' => $name], $details);
        }

        foreach ([
            ['101', 'Standard Queen', 1, 'available'],
            ['102', 'Deluxe King', 1, 'available'],
            ['103', 'Family Room', 1, 'available'],
            ['104', 'Standard Queen', 1, 'available'],
            ['201', 'Deluxe King', 2, 'available'],
            ['202', 'Executive Suite', 2, 'available'],
            ['203', 'Standard Queen', 2, 'available'],
            ['204', 'Family Room', 2, 'cleaning'],
            ['301', 'Deluxe King', 3, 'maintenance'],
            ['302', 'Executive Suite', 3, 'occupied'],
            ['303', 'Standard Queen', 3, 'available'],
            ['304', 'Family Room', 3, 'available'],
        ] as [$number, $typeName, $floorNumber, $status]) {
            Rooms::firstOrCreate(
                ['room_number' => $number],
                [
                    'room_type_id' => RoomType::where('name', $typeName)->value('id'),
                    'floor_id' => Floor::where('floor_number', $floorNumber)->value('id'),
                    'status' => $status,
                ]
            );
        }

        foreach ([
            ['emily.carter@example.com', 'Emily', 'Carter'],
            ['daniel.reyes@example.com', 'Daniel', 'Reyes'],
            ['sofia.nguyen@example.com', 'Sofia', 'Nguyen'],
            ['marcus.bell@example.com', 'Marcus', 'Bell'],
            ['olivia.brown@example.com', 'Olivia', 'Brown'],
            ['noah.patel@example.com', 'Noah', 'Patel'],
        ] as [$email, $firstName, $lastName]) {
            Guests::firstOrCreate(
                ['email' => $email],
                ['first_name' => $firstName, 'last_name' => $lastName, 'nationality' => 'US']
            );
        }

        foreach ([
            ['RES-1001', '101', 'emily.carter@example.com', 'checked_in', -1, 2, 1],
            ['RES-1002', '102', 'daniel.reyes@example.com', 'confirmed', 0, 3, 2],
            ['RES-1003', '103', 'sofia.nguyen@example.com', 'pending', 1, 5, 1],
            ['RES-1004', '104', 'olivia.brown@example.com', 'checked_out', -7, -2, 2],
            ['RES-1005', '201', 'noah.patel@example.com', 'cancelled', 0, 2, 1],
            ['RES-1006', '202', 'marcus.bell@example.com', 'confirmed', 30, 34, 3],
            ['RES-1007', '203', 'emily.carter@example.com', 'checked_in', -2, 1, 1],
        ] as [$number, $roomNumber, $guestEmail, $status, $checkInOffset, $checkOutOffset, $guestsCount]) {
            $reservation = Reservations::updateOrCreate(
                ['reservation_number' => $number],
                [
                    'check_in' => today()->addDays($checkInOffset)->setTime(14, 0),
                    'check_out' => today()->addDays($checkOutOffset)->setTime(11, 0),
                    'status' => $status,
                    'guests_count' => $guestsCount,
                    'subtotal' => 480,
                    'tax' => 38,
                    'total' => 518,
                ]
            );

            $room = Rooms::where('room_number', $roomNumber)->firstOrFail();

            $reservation->rooms()->syncWithoutDetaching([
                $room->id => ['price_per_night' => $room->roomType->base_price],
            ]);
            $reservation->guests()->syncWithoutDetaching([
                Guests::where('email', $guestEmail)->value('id') => ['is_primary' => true],
            ]);
        }
    }
}
