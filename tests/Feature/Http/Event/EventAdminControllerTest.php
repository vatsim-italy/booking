<?php

use App\Enums\EventType;
use App\Livewire\Event\Admin\Overview;
use App\Models\Airport;
use App\Models\Event;
use App\Models\User;
use Tests\TestCase;

it('prevents non-admin users from accessing event admin index', function (): void {
    /** @var TestCase $this */

    /** @var User $user */
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.events.index'))
        ->assertForbidden();
});

it('allows admin users to view event index', function (): void {
    /** @var TestCase $this */

    /** @var User $admin */
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.events.index'))
        ->assertOk()
        ->assertSeeLivewire(Overview::class);
});

it('allows admin users to view create event form', function (): void {
    /** @var TestCase $this */

    /** @var User $admin */
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.events.create'))
        ->assertOk();
});

it('allows admin users to view event details', function (): void {
    /** @var TestCase $this */

    /** @var User $admin */
    $admin = User::factory()->admin()->create();

    /** @var Event $event */
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.events.show', $event))
        ->assertOk()
        ->assertSee($event->name);
});

it('allows admin users to view edit event form', function (): void {
    /** @var TestCase $this */

    /** @var User $admin */
    $admin = User::factory()->admin()->create();

    /** @var Event $event */
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.events.edit', $event))
        ->assertOk();
});

it('pre-fills the image_url field on the edit event form', function (): void {
    /** @var TestCase $this */

    /** @var User $admin */
    $admin = User::factory()->admin()->create();

    /** @var Event $event */
    $event = Event::factory()->create([
        'image_url' => 'https://example.org/poster.png',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.events.edit', $event))->assertOk()->assertSeeHtml('value="https://example.org/poster.png"');
});

it('allows admin users to delete events', function (): void {
    /** @var TestCase $this */

    /** @var User $admin */
    $admin = User::factory()->admin()->create();

    /** @var Event $event */
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.events.destroy', $event))
        ->assertRedirect();

    $this->assertDatabaseMissing('events', [
        'id' => $event->id,
    ]);
});

it('saves the event mail and pre-access time on create and update', function (): void {
    /** @var TestCase $this */
    $data = [
        'event_type_id' => EventType::ONEWAY->value,
        'name' => 'Napoli Real Operations',
        'description' => 'Description',
        'is_online' => 1,
        'show_on_homepage' => 1,
        'import_only' => 0,
        'uses_times' => 1,
        'multiple_bookings_allowed' => 1,
        'is_oceanic_event' => 0,
        'dep' => Airport::factory()->create()->id,
        'arr' => Airport::factory()->create()->id,
        'startEvent' => now()->addMonth()->format('Y-m-d H:i'),
        'endEvent' => now()->addMonth()->addHours(3)->format('Y-m-d H:i'),
        'startBooking' => now()->addWeek()->format('Y-m-d H:i'),
        'endBooking' => now()->addWeeks(3)->format('Y-m-d H:i'),
        'preBooking' => now()->addDays(2)->format('Y-m-d H:i'),
        'mail' => 'staff@example.com',
    ];

    $this->post(route('admin.events.store'), $data)->assertSessionHasNoErrors();

    $event = Event::whereName($data['name'])->firstOrFail();
    expect($event)
        ->mail->toBe('staff@example.com')
        ->preBooking->format('Y-m-d H:i')->toBe($data['preBooking']);

    $this->patch(route('admin.events.update', $event), [...$data, 'mail' => 'other@example.com', 'preBooking' => ''])
        ->assertSessionHasNoErrors();

    expect($event->fresh())
        ->mail->toBe('other@example.com')
        ->preBooking->toBeNull();

    $this->patch(route('admin.events.update', $event), [...$data, 'preBooking' => now()->addWeeks(2)->format('Y-m-d H:i')])
        ->assertSessionHasErrors('preBooking');
});
