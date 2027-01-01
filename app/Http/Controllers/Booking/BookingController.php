<?php

namespace App\Http\Controllers\Booking;

use App\Models\Event;
use App\Models\Booking;
use App\Enums\EventType;
use App\Enums\BookingStatus;
use Illuminate\Http\Request;
use App\Events\BookingConfirmed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\UpdateBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request, Event $event): View|RedirectResponse
    {
        return view('booking.overview', ['event' => $event]);
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        if ($booking->event->event_type_id === EventType::MULTIFLIGHTS->value) {
            $booking->load(['flights.airportDep', 'flights.airportArr']);

            return view('booking.show_multiflights', ['booking' => $booking]);
        }

        $booking->load([
            'event.links.type',
            'flights.airportDep.links.type',
            'flights.airportDep.links.airport',
            'flights.airportArr.links.type',
            'flights.airportArr.links.airport',
        ]);

        $flight = $booking->flights->first();

        return view('booking.show', ['booking' => $booking, 'flight' => $flight, 'fullRotation' => $booking->fullRotation()]);
    }

    public function edit(Booking $booking): View|RedirectResponse
    {
        $this->authorize('edit', $booking);

        // Check if editable for BOOKED status
        if ($booking->status === BookingStatus::BOOKED && !$booking->is_callsign_editable && !$booking->allowsAircraftChoice()) {
            flashMessage('info', __('Danger'), __('You cannot edit the booking!'));

            return to_route('events.bookings.index', $booking->event);
        }

        // Show edit form
        if ($booking->event->event_type_id === EventType::MULTIFLIGHTS->value) {
            $booking->load(['flights.airportDep', 'flights.airportArr']);

            return view('booking.edit_multiflights', ['booking' => $booking]);
        }

        $booking->load([
            'aircraftTypeGroup.types',
            'event.links.type',
            'flights.airportDep.links.type',
            'flights.airportDep.links.airport',
            'flights.airportArr.links.type',
            'flights.airportArr.links.airport',
        ]);

        $flight = $booking->flights->first();

        return view('booking.edit', ['booking' => $booking, 'flight' => $flight, 'fullRotation' => $booking->fullRotation()]);
    }

    public function update(UpdateBooking $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);

        $wasReserved = $booking->status === BookingStatus::RESERVED;

        $booking = DB::transaction(function () use ($request, $booking): Booking {
            // Lock the row so the reservation cleanup can't free it mid-confirm
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless($booking->user_id === $request->user()->id, 403);

            $this->applyChanges($request, $booking);

            return $booking;
        });

        if (! $wasReserved) {
            flashMessage('success', __('Booking edited!'), __('Booking has been edited!'));

            return to_route('events.bookings.index', $booking->event);
        }

        // Outside of the transaction: a mail failure must not undo the confirmation
        event(new BookingConfirmed($booking));
        $hasRealMailDriver = ! in_array(config('mail.default'), ['log', 'array']);
        if ($hasRealMailDriver) {
            $message = __('Your booking has been confirmed. You should shortly receive an email with your booking details. Be sure to also check your spam folder.');
        } else {
            $message = __('Your booking has been confirmed');
        }

        flashMessage(
            'success',
            __('Booking confirmed!'),
            $message
        );

        return to_route('events.bookings.index', $booking->event);
    }

    private function applyChanges(UpdateBooking $request, Booking $booking): void
    {
        $fillsInRequestSlot = $booking->awaitsPilotDetails();

        if ($booking->is_callsign_editable || $fillsInRequestSlot) {
            $booking->callsign = $request->callsign;
        }

        if (($booking->allowsAircraftChoice() || $fillsInRequestSlot) && $request->has('acType')) {
            $booking->acType = $request->acType;
        }

        if ($booking->event->is_oceanic_event && $request->filled('selcal')) {
            $booking->selcal = $request->selcal;
        }

        $flight = $booking->flights->first();

        if ($fillsInRequestSlot && $flight) {
            // Only airports that staff left open can be picked
            foreach ($flight->openAirportFields() as $field) {
                $flight->$field = $request->integer($field);
            }

            $flight->save();
        }

        $booking->status = BookingStatus::BOOKED;
        $booking->save();
    }
}
