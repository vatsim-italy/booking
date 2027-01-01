<?php

use App\Models\AircraftType;
use App\Models\AircraftTypeGroup;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

beforeEach(function (): void {
    Notification::fake();

    $group = AircraftTypeGroup::create(['name' => 'Narrow body']);
    $group->types()->attach(AircraftType::create(['type' => 'A320']));
    $group->types()->attach(AircraftType::create(['type' => 'B738']));

    $event = Event::factory()->create(['startBooking' => now()->subDay(), 'endBooking' => now()->addDay()]);
    $this->pilot = User::factory()->create();
    $this->booking = Booking::factory()->reserved()->create([
        'event_id' => $event->id,
        'user_id' => $this->pilot->id,
        'aircraft_type_group_id' => $group->id,
    ]);
    Flight::factory()->create(['booking_id' => $this->booking->id]);
});

it('lets the pilot pick a type from the aircraft type group', function (): void {
    /** @var TestCase $this */
    $this->actingAs($this->pilot)->get(route('bookings.edit', $this->booking))->assertOk()->assertSeeHtmlInOrder(['<select', 'A320', 'B738']);

    $this->actingAs($this->pilot)->patch(route('bookings.update', $this->booking), ['acType' => 'B738'])
        ->assertSessionHasNoErrors();

    expect($this->booking->fresh()->acType)->toBe('B738');
});

it('refuses a type outside of the aircraft type group', function (): void {
    /** @var TestCase $this */
    $this->actingAs($this->pilot)->patch(route('bookings.update', $this->booking), ['acType' => 'B77W'])
        ->assertSessionHasErrors('acType');
});
