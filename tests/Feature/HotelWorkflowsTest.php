<?php

namespace Tests\Feature;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_workspaces_are_separate(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'receptionist']));
        $this->get(route('guests.index'))->assertOk();
        $this->get(route('reservations.index'))->assertOk();
        $this->get(route('invoices.index'))->assertOk();
        $this->get(route('housekeeping-tasks.index'))->assertForbidden();
        $this->get(route('maintenance-requests.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'housekeeper']));
        $this->get(route('housekeeping-tasks.index'))->assertOk();
        $this->get(route('rooms.housekeeping'))->assertOk();
        $this->get(route('maintenance-requests.index'))->assertForbidden();
        $this->get(route('guests.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'maintenance']));
        $this->get(route('maintenance-requests.index'))->assertOk();
        $this->get(route('rooms.maintenance'))->assertOk();
        $this->get(route('housekeeping-tasks.index'))->assertForbidden();
        $this->get(route('invoices.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'manager']));
        $this->get(route('rooms.index'))->assertOk();
        $this->get(route('housekeeping-tasks.index'))->assertOk();
        $this->get(route('maintenance-requests.index'))->assertOk();
    }

    public function test_workspace_pages_render_with_related_records(): void
    {
        $room = Rooms::factory()->create(['room_number' => 'R101']);
        $guest = Guests::factory()->create(['first_name' => 'Emily', 'last_name' => 'Carter']);
        $reservation = $this->reservation('checked_out', $room, $guest);
        $invoice = Invoice::factory()->create(['reservation_id' => $reservation->id]);

        $this->actingAs(User::factory()->create(['role' => 'receptionist']));
        $this->get(route('reservations.index'))->assertOk()->assertSee('R101');
        $this->get(route('reservations.show', $reservation))->assertOk()->assertSee('Emily Carter');
        $this->get(route('invoices.index'))->assertOk()->assertSee($invoice->invoice_number);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee($invoice->invoice_number);
        $this->get(route('guests.show', $guest))->assertOk()->assertSee($reservation->reservation_number);

        $task = HousekeepingTask::factory()->create(['room_id' => $room->id]);

        $this->actingAs(User::factory()->create(['role' => 'housekeeper']));
        $this->get(route('rooms.housekeeping'))->assertOk()->assertSee('Rooms to turn around');
        $this->get(route('housekeeping-tasks.index'))->assertOk()->assertSee('R101');

        $request = MaintenanceRequest::factory()->create([
            'room_id' => $room->id,
            'title' => 'Broken lamp',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'maintenance']));
        $this->get(route('rooms.maintenance'))->assertOk()->assertSee('Rooms needing attention');
        $this->get(route('maintenance-requests.index'))->assertOk()->assertSee('Broken lamp');
    }

    public function test_guest_profiles_can_be_registered_and_updated(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($receptionist)
            ->post(route('guests.store'), [
                'first_name' => 'Amelia',
                'last_name' => 'Scott',
                'email' => 'amelia@example.com',
                'phone' => '+1 555 0100',
                'nationality' => 'GB',
                'id_document' => 'PASS-123456',
            ])
            ->assertRedirect();

        $guest = Guests::where('email', 'amelia@example.com')->firstOrFail();

        $this->assertDatabaseHas('guests', [
            'id' => $guest->id,
            'first_name' => 'Amelia',
            'last_name' => 'Scott',
        ]);

        $this->actingAs($receptionist)
            ->patch(route('guests.update', $guest), [
                'first_name' => 'Amelia',
                'last_name' => 'Scott',
                'email' => 'amelia@example.com',
                'phone' => '+44 20 7946 0958',
                'nationality' => 'GB',
            ])
            ->assertRedirect(route('guests.show', $guest));

        $this->assertDatabaseHas('guests', [
            'id' => $guest->id,
            'phone' => '+44 20 7946 0958',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $receptionist->id,
            'action' => 'guest.created',
            'entity_id' => $guest->id,
        ]);
    }

    public function test_reservations_are_priced_and_guarded_against_overbooking(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $roomType = RoomType::factory()->create(['capacity' => 2, 'base_price' => 100]);
        $room = Rooms::factory()->create(['room_type_id' => $roomType->id, 'status' => 'available']);
        $guest = Guests::factory()->create();

        $payload = [
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => today()->addDay()->toDateString(),
            'check_out' => today()->addDays(3)->toDateString(),
            'guests_count' => 2,
            'status' => 'confirmed',
        ];

        $this->actingAs($receptionist)
            ->post(route('reservations.store'), $payload)
            ->assertRedirect();

        $reservation = Reservations::firstOrFail();

        $this->assertSame('confirmed', $reservation->status);
        $this->assertSame(200.0, (float) $reservation->subtotal);
        $this->assertSame(24.0, (float) $reservation->tax);
        $this->assertSame(224.0, (float) $reservation->total);
        $this->assertTrue($reservation->rooms->contains($room));
        $this->assertTrue($reservation->guests->contains($guest));

        $this->actingAs($receptionist)
            ->post(route('reservations.store'), $payload)
            ->assertSessionHasErrors('room_id');

        $this->actingAs($receptionist)
            ->post(route('reservations.store'), array_replace($payload, [
                'check_in' => today()->addDays(10)->toDateString(),
                'check_out' => today()->addDays(12)->toDateString(),
                'guests_count' => 3,
            ]))
            ->assertSessionHasErrors('guests_count');
    }

    public function test_check_in_creates_invoice_and_marks_room_occupied(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $room = Rooms::factory()->create(['status' => 'available']);
        $guest = Guests::factory()->create();
        $reservation = $this->reservation('confirmed', $room, $guest);

        $this->actingAs($receptionist)
            ->post(route('reservations.check-in', $reservation))
            ->assertRedirect();

        $this->assertSame('checked_in', $reservation->fresh()->status);
        $this->assertSame('occupied', $room->fresh()->status);

        $invoice = Invoice::where('reservation_id', $reservation->id)->firstOrFail();

        $this->assertSame(224.0, (float) $invoice->total);
        $this->assertSame(224.0, (float) $invoice->amount_due);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Room charge',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'reservation.checked_in',
            'entity_id' => $reservation->id,
        ]);
    }

    public function test_check_out_releases_room_to_cleaning_and_creates_task(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $room = Rooms::factory()->create(['status' => 'occupied']);
        $guest = Guests::factory()->create();
        $reservation = $this->reservation('checked_in', $room, $guest);

        $this->actingAs($receptionist)
            ->post(route('reservations.check-out', $reservation))
            ->assertRedirect();

        $this->assertSame('checked_out', $reservation->fresh()->status);
        $this->assertSame('cleaning', $room->fresh()->status);

        $this->assertDatabaseHas('housekeeping_tasks', [
            'room_id' => $room->id,
            'task_type' => 'checkout_cleaning',
            'status' => 'pending',
        ]);

        $task = HousekeepingTask::where('room_id', $room->id)->firstOrFail();

        $this->assertStringContainsString($reservation->reservation_number, (string) $task->notes);
        $this->assertDatabaseHas('invoices', [
            'reservation_id' => $reservation->id,
            'total' => 224,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'reservation.checked_out',
            'entity_id' => $reservation->id,
        ]);
    }

    public function test_housekeeping_lifecycle_updates_room_status(): void
    {
        $housekeeper = User::factory()->create(['role' => 'housekeeper']);
        $room = Rooms::factory()->create(['status' => 'available']);
        $task = HousekeepingTask::factory()->create([
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $this->actingAs($housekeeper)
            ->post(route('housekeeping-tasks.start', $task))
            ->assertRedirect();

        $this->assertSame('in_progress', $task->fresh()->status);
        $this->assertSame($housekeeper->id, $task->fresh()->assigned_to);
        $this->assertSame('cleaning', $room->fresh()->status);

        $this->actingAs($housekeeper)
            ->post(route('housekeeping-tasks.complete', $task))
            ->assertRedirect();

        $this->assertSame('completed', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
        $this->assertSame('available', $room->fresh()->status);

        $anotherRoom = Rooms::factory()->create(['status' => 'available']);

        $this->actingAs($housekeeper)
            ->post(route('housekeeping-tasks.store'), [
                'room_id' => $anotherRoom->id,
                'task_type' => 'deep_cleaning',
                'priority' => 'high',
                'notes' => 'Manual deep clean request.',
            ])
            ->assertRedirect(route('housekeeping-tasks.index'));

        $this->assertDatabaseHas('housekeeping_tasks', [
            'room_id' => $anotherRoom->id,
            'task_type' => 'deep_cleaning',
            'status' => 'pending',
        ]);
        $this->assertSame('cleaning', $anotherRoom->fresh()->status);
    }

    public function test_maintenance_lifecycle_updates_room_status(): void
    {
        $technician = User::factory()->create(['role' => 'maintenance']);
        $room = Rooms::factory()->create(['status' => 'available']);
        $request = MaintenanceRequest::factory()->create([
            'room_id' => $room->id,
            'status' => 'open',
        ]);

        $this->actingAs($technician)
            ->post(route('maintenance-requests.start', $request))
            ->assertRedirect();

        $this->assertSame('in_progress', $request->fresh()->status);
        $this->assertSame($technician->id, $request->fresh()->assigned_to);
        $this->assertSame('maintenance', $room->fresh()->status);

        $this->actingAs($technician)
            ->post(route('maintenance-requests.resolve', $request), [
                'actual_cost' => 45,
                'resolution_notes' => 'Replaced the faulty part.',
            ])
            ->assertRedirect();

        $this->assertSame('resolved', $request->fresh()->status);
        $this->assertSame(45.0, (float) $request->fresh()->actual_cost);
        $this->assertSame('available', $room->fresh()->status);

        $anotherRoom = Rooms::factory()->create(['status' => 'available']);

        $this->actingAs($technician)
            ->post(route('maintenance-requests.store'), [
                'room_id' => $anotherRoom->id,
                'title' => 'Leaking tap',
                'description' => 'The basin tap keeps dripping.',
                'priority' => 'urgent',
            ])
            ->assertRedirect(route('maintenance-requests.index'));

        $this->assertDatabaseHas('maintenance_requests', [
            'room_id' => $anotherRoom->id,
            'title' => 'Leaking tap',
            'status' => 'open',
            'reported_by' => $technician->id,
        ]);
        $this->assertSame('maintenance', $anotherRoom->fresh()->status);
    }

    public function test_payments_update_invoice_balance_and_status(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $reservation = $this->reservation('checked_out', Rooms::factory()->create(), Guests::factory()->create());
        $invoice = Invoice::factory()->create([
            'reservation_id' => $reservation->id,
            'subtotal' => 200,
            'tax' => 24,
            'total' => 224,
            'amount_paid' => 0,
            'amount_due' => 224,
            'status' => 'issued',
        ]);

        InvoiceItems::factory()->create([
            'invoice_id' => $invoice->id,
            'description' => 'Room charge',
            'subtotal' => 200,
            'tax' => 24,
            'total' => 224,
        ]);

        $this->actingAs($receptionist)
            ->post(route('payments.store', $invoice), [
                'amount' => 100,
                'method' => 'card',
                'transaction_reference' => 'TXN-PAY-1',
            ])
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame(100.0, (float) $invoice->fresh()->amount_paid);
        $this->assertSame(124.0, (float) $invoice->fresh()->amount_due);
        $this->assertSame('partially_paid', $invoice->fresh()->status);

        $this->actingAs($receptionist)
            ->post(route('payments.store', $invoice), [
                'amount' => 124,
                'method' => 'cash',
                'transaction_reference' => 'TXN-PAY-2',
            ])
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame(224.0, (float) $invoice->fresh()->amount_paid);
        $this->assertSame(0.0, (float) $invoice->fresh()->amount_due);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(2, Payment::where('invoice_id', $invoice->id)->count());

        $this->actingAs($receptionist)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('TXN-PAY-1');
    }

    private function reservation(string $status, Rooms $room, Guests $guest): Reservations
    {
        $reservation = Reservations::factory()->create([
            'status' => $status,
            'check_in' => today()->subDay(),
            'check_out' => today()->addDay(),
            'subtotal' => 200,
            'tax' => 24,
            'discount' => 0,
            'total' => 224,
        ]);

        $reservation->rooms()->attach($room, ['price_per_night' => 100]);
        $reservation->guests()->attach($guest, ['is_primary' => true]);

        return $reservation;
    }
}
