<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Event;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[\Illuminate\Console\Attributes\Description('Clean up reservations that have exceeded the timeout. If no event is provided, it is done for all active events.')]
#[\Illuminate\Console\Attributes\Signature('event:cleanup-reservations {eventId?}')]
class EventCleanupReservationsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $eventId = $this->argument('eventId');
        if ($eventId) {
            $event = Event::find($eventId);
            if (!$event) {
                $this->error('Could not find event with id ' . $eventId);
                return Command::FAILURE;
            }

            $this->cleanupReservations($event);
        } else {
            $this->withProgressBar(Event::query()->upcoming()->online()->get(), function (Event $event): void {
                $this->cleanupReservations($event);
            });
        }

        return Command::SUCCESS;
    }

    /**
     * Re-read under lock: the pilot may have confirmed the booking since the query ran.
     */
    private function release(Booking $booking): void
    {
        $booking = Booking::query()
            ->reserved()
            ->where('updated_at', '<=', now()->subMinutes(Booking::RESERVATION_TIMEOUT_MINUTES))
            ->lockForUpdate()
            ->find($booking->id);

        $booking?->forceFill(['status' => BookingStatus::UNASSIGNED, 'user_id' => null])->save();
    }

    private function cleanupReservations(Event $event): void
    {
        $event->bookings()
            ->reserved()
            ->where('updated_at', '<=', now()->subMinutes(Booking::RESERVATION_TIMEOUT_MINUTES))
            ->chunkById(100, function (\Illuminate\Database\Eloquent\Collection $bookings): void {
                /** @var Booking $booking */
                foreach ($bookings as $booking) {
                    DB::transaction(fn () => $this->release($booking));
                }
            });
    }
}
