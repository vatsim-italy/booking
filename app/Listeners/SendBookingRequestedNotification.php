<?php

namespace App\Listeners;

use App\Events\BookingRequested;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendBookingRequestedNotification implements ShouldQueue
{
    public function handle(BookingRequested $event): void
    {
        $staffMail = $event->booking->event->mail;

        if (! $staffMail) {
            return;
        }

        activity()
            ->by(auth()->user())
            ->on($event->booking)
            ->log('Booking requested');

        Notification::route('mail', $staffMail)
            ->notify(new \App\Notifications\BookingRequested($event->booking));
    }
}
