<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Flight;
use App\Models\User;
use App\Services\PreAccessService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

function preAccessSlot(array $event = []): Booking
{
    $booking = Booking::factory()->unassigned()->create([
        'event_id' => Event::factory()->create([
            'preBooking' => now()->subHour(),
            'startBooking' => now()->addDay(),
            'endBooking' => now()->addWeek(),
            ...$event,
        ])->id,
    ]);
    Flight::factory()->create(['booking_id' => $booking->id]);

    return $booking;
}

function preAccessUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_preaccess' => true])->save();

    return $user;
}

it('opens bookings earlier for users with pre-access only', function (): void {
    /** @var TestCase $this */
    $booking = preAccessSlot();

    $this->actingAs(User::factory()->create())
        ->post(route('bookings.reservation.store', $booking))
        ->assertForbidden();

    $this->actingAs($user = preAccessUser())
        ->post(route('bookings.reservation.store', $booking))
        ->assertRedirect(route('bookings.edit', $booking));

    expect($booking->fresh()->user_id)->toBe($user->id);
});

it('shows the slots earlier to users with pre-access only', function (): void {
    /** @var TestCase $this */
    $booking = preAccessSlot();

    $this->actingAs(User::factory()->create())
        ->get(route('events.bookings.index', $booking->event))
        ->assertSee('Bookings will be available at')
        ->assertDontSee('BOOK NOW');

    $this->actingAs(preAccessUser())
        ->get(route('events.bookings.index', $booking->event))
        ->assertSee('BOOK NOW');
});

it('uses the regular opening time for events without pre-access', function (): void {
    /** @var TestCase $this */
    $booking = preAccessSlot(['preBooking' => null]);

    $this->actingAs(preAccessUser())
        ->post(route('bookings.reservation.store', $booking))
        ->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::UNASSIGNED);
});

it('gives pre-access to listed users, and survives a list that is down', function (): void {
    /** @var TestCase $this */
    config(['services.preaccess.url' => 'https://lists.test/index.json']);
    [$listed, $other] = User::factory()->count(2)->create();
    Http::fake([
        'lists.test/index.json' => Http::response(['https://lists.test/down.json', 'https://lists.test/vip.json']),
        'lists.test/down.json' => Http::response(status: 500),
        'lists.test/vip.json' => Http::response([(string) $listed->id]),
    ]);

    $this->artisan('users:update-preaccess')->assertSuccessful();

    expect($listed->fresh()->is_preaccess)->toBeTrue();
    expect($other->fresh()->is_preaccess)->toBeFalse();
});

it('does not fetch anything without an index url', function (): void {
    config(['services.preaccess.url' => null]);
    Http::fake();

    expect(resolve(PreAccessService::class)->cids())->toBeEmpty();
    Http::assertNothingSent();
});
