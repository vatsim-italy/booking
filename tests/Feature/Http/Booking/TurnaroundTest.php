<?php

use App\Enums\EventType;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Flight;
use App\Models\User;
use Tests\TestCase;

it('stores the turnaround callsign and request slot of a booking', function (): void {
    /** @var TestCase $this */
    $event = Event::factory()->create(['event_type_id' => EventType::ONEWAY->value]);

    $this->post(route('admin.bookings.store'), [
        'id' => $event->id,
        'event_id' => $event->id,
        'bulk' => 0,
        'is_callsign_editable' => 0,
        'is_actype_editable' => 0,
        'is_request_slot' => 1,
        'callsign' => 'ITY1',
        'turnaroundCS' => 'ity2',
        'dep' => $event->dep,
        'arr' => $event->arr,
    ])->assertSessionHasNoErrors();

    expect(Booking::whereCallsign('ITY1')->first())
        ->turnaroundCS->toBe('ITY2')
        ->is_request_slot->toBeTrue();
});

it('shows the rotation with a reserve button for free flights', function (): void {
    /** @var TestCase $this */
    $pilot = User::factory()->create();
    $event = Event::factory()->create([
        'startBooking' => now()->subDay(),
        'endBooking' => now()->addDay(),
        'multiple_bookings_allowed' => true,
    ]);
    $mine = Booking::factory()->booked()->create([
        'event_id' => $event->id,
        'user_id' => $pilot->id,
        'callsign' => 'ITY1',
        'turnaroundCS' => 'ITY2',
    ]);
    $next = Booking::factory()->unassigned()->create(['event_id' => $event->id, 'callsign' => 'ITY2']);
    Flight::factory()->create(['booking_id' => $mine->id]);
    Flight::factory()->create(['booking_id' => $next->id]);

    $this->actingAs($pilot)->get(route('bookings.show', $mine))
        ->assertOk()
        ->assertSee('Turnaround Rotation')
        ->assertSee('ITY2')
        ->assertSee(route('bookings.reservation.store', $next));
});
