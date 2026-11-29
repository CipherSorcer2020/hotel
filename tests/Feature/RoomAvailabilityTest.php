<?php

namespace Tests\Feature;

use App\Models\Floor;
use App\Models\Guests;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class RoomAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_derives_room_statuses_from_active_reservations(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'receptionist']));

        $floor = Floor::factory()->create();
        $type = RoomType::factory()->create();
        $shared = ['room_type_id' => $type->id, 'floor_id' => $floor->id];

        $occupiedRoom = Rooms::factory()->create($shared + ['room_number' => 'A101']);
        $reservedRoom = Rooms::factory()->create($shared + ['room_number' => 'A102']);
        Rooms::factory()->create($shared + ['room_number' => 'A103']);
        $cancelledRoom = Rooms::factory()->create($shared + ['room_number' => 'A104']);
        $cleaningRoom = Rooms::factory()->create($shared + ['room_number' => 'A105', 'status' => 'cleaning']);

        $emily = Guests::factory()->create(['first_name' => 'Emily', 'last_name' => 'Carter']);
        $daniel = Guests::factory()->create(['first_name' => 'Daniel', 'last_name' => 'Reyes']);

        $stay = ['check_in' => today()->subDay(), 'check_out' => today()->addDay()];

        $checkedIn = Reservations::factory()->create($stay + [
            'reservation_number' => 'RES-A1',
            'status' => 'checked_in',
        ]);
        $checkedIn->rooms()->attach($occupiedRoom, ['price_per_night' => 120]);
        $checkedIn->guests()->attach($emily, ['is_primary' => true]);

        $confirmed = Reservations::factory()->create($stay + [
            'reservation_number' => 'RES-A2',
            'status' => 'confirmed',
        ]);
        $confirmed->rooms()->attach($reservedRoom, ['price_per_night' => 150]);
        $confirmed->guests()->attach($daniel, ['is_primary' => true]);

        $cancelled = Reservations::factory()->create($stay + [
            'reservation_number' => 'RES-A3',
            'status' => 'cancelled',
        ]);
        $cancelled->rooms()->attach($cancelledRoom, ['price_per_night' => 120]);

        $response = $this->get(route('rooms.index'));

        $response->assertOk()
            ->assertViewHas('rooms', function (Collection $rooms): bool {
                return $rooms->firstWhere('room.room_number', 'A101')['status'] === 'occupied'
                    && $rooms->firstWhere('room.room_number', 'A102')['status'] === 'reserved'
                    && $rooms->firstWhere('room.room_number', 'A103')['status'] === 'available'
                    && $rooms->firstWhere('room.room_number', 'A104')['status'] === 'available'
                    && $rooms->firstWhere('room.room_number', 'A105')['status'] === 'cleaning';
            })
            ->assertSee('Emily Carter')
            ->assertSee('Daniel Reyes')
            ->assertSee('RES-A2')
            ->assertDontSee('RES-A3');
    }

    public function test_it_recalculates_availability_for_a_different_stay_window(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $room = Rooms::factory()->create(['room_number' => 'B201']);
        $guest = Guests::factory()->create();
        $reservation = Reservations::factory()->create([
            'status' => 'confirmed',
            'check_in' => today()->addDays(10),
            'check_out' => today()->addDays(12),
        ]);
        $reservation->rooms()->attach($room, ['price_per_night' => 180]);
        $reservation->guests()->attach($guest, ['is_primary' => true]);

        $this->get(route('rooms.index'))->assertViewHas('rooms', function (Collection $rooms): bool {
            return $rooms->firstWhere('room.room_number', 'B201')['status'] === 'available';
        });

        $this->get(route('rooms.index', [
            'check_in' => today()->addDays(10)->toDateString(),
            'check_out' => today()->addDays(12)->toDateString(),
        ]))
            ->assertOk()
            ->assertViewHas('rooms', function (Collection $rooms): bool {
                return $rooms->firstWhere('room.room_number', 'B201')['status'] === 'reserved';
            });
    }

    public function test_it_filters_by_status_and_rejects_invalid_dates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'manager']));

        Rooms::factory()->create(['room_number' => 'C301', 'status' => 'available']);
        Rooms::factory()->create(['room_number' => 'C302', 'status' => 'maintenance']);

        $this->get(route('rooms.index', ['status' => 'available']))
            ->assertOk()
            ->assertSee('C301')
            ->assertDontSee('C302');

        $this->get(route('rooms.index', [
            'check_in' => 'not-a-date',
            'check_out' => today()->addDay()->toDateString(),
        ]))->assertSessionHasErrors('check_in');
    }

    public function test_guests_are_sent_to_login_and_role_pages_are_protected(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('rooms.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'housekeeper']))
            ->get(route('rooms.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'receptionist']))
            ->get(route('rooms.housekeeping'))
            ->assertForbidden();
    }

    public function test_dashboard_routes_each_role_to_its_workspace(): void
    {
        $destinations = [
            'admin' => 'rooms.index',
            'manager' => 'rooms.index',
            'receptionist' => 'rooms.index',
            'housekeeper' => 'rooms.housekeeping',
            'maintenance' => 'rooms.maintenance',
        ];

        foreach ($destinations as $role => $routeName) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('dashboard'))
                ->assertRedirect(route($routeName));
        }
    }
}
