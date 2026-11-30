<?php

namespace Tests\Feature;

use App\Models\GuestRequest;
use App\Models\Guests;
use App\Models\Invoice;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_portal_is_separate_from_staff_workspaces(): void
    {
        $this->actingAs($this->guestUser());

        $this->get(route('guest.portal'))->assertOk();
        $this->get(route('guest.reservations'))->assertOk();
        $this->get(route('guest.invoices'))->assertOk();
        $this->get(route('guest.requests'))->assertOk();
        $this->get(route('rooms.index'))->assertForbidden();
        $this->get(route('guests.index'))->assertForbidden();
        $this->get(route('guest-requests.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'receptionist']));

        $this->get(route('guest.portal'))->assertForbidden();
        $this->get(route('guest-requests.index'))->assertOk();
    }

    public function test_guests_only_see_their_own_reservations_and_invoices(): void
    {
        $owner = $this->guestUser();
        $other = $this->guestUser();

        $roomType = RoomType::factory()->create(['capacity' => 3, 'base_price' => 140]);
        $room = Rooms::factory()->create(['room_type_id' => $roomType->id]);

        $ownReservation = $this->reservation('confirmed', 'RES-GUEST-1', $room, $owner->guest);
        $otherReservation = $this->reservation('confirmed', 'RES-GUEST-2', $room, $other->guest);

        $ownInvoice = Invoice::factory()->create([
            'reservation_id' => $ownReservation->id,
            'invoice_number' => 'INV-GUEST-1',
        ]);
        $otherInvoice = Invoice::factory()->create([
            'reservation_id' => $otherReservation->id,
            'invoice_number' => 'INV-GUEST-2',
        ]);

        $this->actingAs($owner)
            ->get(route('guest.reservations'))
            ->assertOk()
            ->assertSee('RES-GUEST-1')
            ->assertDontSee('RES-GUEST-2');

        $this->get(route('guest.reservations.show', $ownReservation))->assertOk();
        $this->get(route('guest.reservations.show', $otherReservation))->assertNotFound();

        $this->get(route('guest.invoices'))
            ->assertOk()
            ->assertSee('INV-GUEST-1')
            ->assertDontSee('INV-GUEST-2');

        $this->get(route('guest.invoices.show', $ownInvoice))->assertOk();
        $this->get(route('guest.invoices.show', $otherInvoice))->assertNotFound();
    }

    public function test_guests_can_request_service_and_front_desk_can_respond(): void
    {
        $guestUser = $this->guestUser();
        $roomType = RoomType::factory()->create(['capacity' => 2, 'base_price' => 120]);
        $room = Rooms::factory()->create(['room_type_id' => $roomType->id]);
        $reservation = $this->reservation('checked_in', 'RES-GUEST-3', $room, $guestUser->guest);

        $this->actingAs($guestUser)
            ->get(route('guest.requests'))
            ->assertOk()
            ->assertSee('Send a request');

        $this->post(route('guest.requests.store'), [
            'category' => 'maintenance',
            'title' => 'Leaking tap',
            'description' => 'The bathroom tap keeps dripping.',
            'priority' => 'high',
        ])->assertRedirect();

        $request = GuestRequest::firstOrFail();

        $this->assertDatabaseHas('guest_requests', [
            'id' => $request->id,
            'guest_id' => $guestUser->guest->id,
            'reservation_id' => $reservation->id,
            'room_id' => $room->id,
            'category' => 'maintenance',
            'status' => 'open',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'receptionist']));

        $this->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('Leaking tap');

        $this->patch(route('guest-requests.update', $request), [
            'status' => 'in_progress',
            'staff_notes' => 'Technician notified.',
        ])->assertRedirect();

        $this->assertDatabaseHas('guest_requests', [
            'id' => $request->id,
            'status' => 'in_progress',
            'staff_notes' => 'Technician notified.',
        ]);

        $this->actingAs($guestUser)
            ->get(route('guest.requests'))
            ->assertOk()
            ->assertSee('Technician notified.');
    }

    public function test_staff_and_guest_sign_in_pages_reject_the_other_account_type(): void
    {
        $guest = $this->guestUser();
        $staff = User::factory()->create(['role' => 'receptionist']);

        $this->post(route('login'), [
            'email' => $guest->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('guest.login.store'), [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('guest.login.store'), [
            'email' => $guest->email,
            'password' => 'password',
        ])->assertRedirect(route('guest.portal', absolute: false));

        $this->assertAuthenticatedAs($guest);
    }

    private function guestUser(): User
    {
        $profile = Guests::factory()->create();

        return User::factory()->create([
            'role' => 'guest',
            'guest_id' => $profile->id,
        ]);
    }

    private function reservation(string $status, string $number, Rooms $room, Guests $guest): Reservations
    {
        $reservation = Reservations::factory()->create([
            'reservation_number' => $number,
            'status' => $status,
            'check_in' => today()->addDay(),
            'check_out' => today()->addDays(3),
        ]);

        $reservation->rooms()->attach($room, ['price_per_night' => 120]);
        $reservation->guests()->attach($guest, ['is_primary' => true]);

        return $reservation;
    }
}
