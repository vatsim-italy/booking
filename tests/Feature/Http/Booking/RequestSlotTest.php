<?php

use App\Enums\BookingStatus;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

function reservedRequestSlot(User $pilot): Booking
{
    $event = Event::factory()->create(['startBooking' => now()->subDay(), 'endBooking' => now()->addDay()]);
    $booking = Booking::factory()->reserved()->create([
        'event_id' => $event->id,
        'user_id' => $pilot->id,
        'is_request_slot' => true,
    ]);
    Flight::factory()->create([
        'booking_id' => $booking->id,
        'dep' => $event->dep,
        'arr' => Airport::factory()->create(['icao' => 'ZZZZ'])->id,
    ]);

    return $booking;
}

it('lets the pilot fill in a request slot', function (): void {
    /** @var TestCase $this */
    Notification::fake();
    $pilot = User::factory()->create();
    $booking = reservedRequestSlot($pilot);
    $flight = $booking->flights()->first();
    $destination = Airport::factory()->create();

    $this->actingAs($pilot)->get(route('bookings.edit', $booking))->assertOk()->assertSeeHtml('name="callsign"')->assertSeeHtml('name="arr"')->assertDontSeeHtml('name="dep"');

    $this->actingAs($pilot)->patch(route('bookings.update', $booking), [
        'callsign' => 'ITY123',
        'acType' => 'A320',
        // Staff already set the departure, so this has to be ignored
        'dep' => $destination->id,
        'arr' => $destination->id,
        'checkStudy' => 1,
        'checkCharts' => 1,
    ])->assertRedirect(route('events.bookings.index', $booking->event));

    expect($booking->refresh())
        ->status->toBe(BookingStatus::BOOKED)
        ->callsign->toBe('ITY123')
        ->acType->toBe('A320');
    expect($flight->fresh())
        ->dep->toBe($flight->dep)
        ->arr->toBe($destination->id);
});

it('refuses an incomplete request slot', function (): void {
    /** @var TestCase $this */
    $pilot = User::factory()->create();
    $booking = reservedRequestSlot($pilot);

    $this->actingAs($pilot)->patch(route('bookings.update', $booking), [
        'arr' => $booking->flights()->first()->arr,
    ])->assertSessionHasErrors(['callsign', 'acType', 'arr']);

    expect($booking->fresh()->status)->toBe(BookingStatus::RESERVED);
});

it('clears the details of the pilot when a request slot is cancelled', function (): void {
    /** @var TestCase $this */
    $pilot = User::factory()->create();
    $booking = reservedRequestSlot($pilot);
    $booking->update(['callsign' => 'ITY123', 'acType' => 'A320']);

    $this->actingAs($pilot)->delete(route('bookings.cancellation.destroy', $booking));

    expect($booking->fresh())
        ->status->toBe(BookingStatus::UNASSIGNED)
        ->callsign->toBeNull()
        ->acType->toBeNull();
});

it('lets pilots search for airports', function (): void {
    /** @var TestCase $this */
    $airport = Airport::factory()->create();

    $this->actingAs(User::factory()->create())
        ->getJson(route('airports.search', ['q' => $airport->icao]))
        ->assertOk()
        ->assertJsonFragment(['value' => $airport->id]);
});
