@php
    use App\Enums\BookingStatus;

    $isMine = auth()->check() && $booking->user_id === auth()->id();
@endphp

@if ($booking->status === BookingStatus::BOOKED)
    @if ($isMine)
        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-info">My booking</a>
    @else
        <button class="btn btn-dark disabled">Booked [{{ $booking->user->id }}]</button>
    @endif
@elseif ($booking->status === BookingStatus::RESERVED)
    @if ($isMine)
        <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-info">My reservation</a>
    @else
        <button class="btn btn-dark disabled">
            Reserved @can('admin')[{{ $booking->user->pic }}]@endcan
        </button>
    @endif
@elseif (!auth()->check())
    <a href="{{ route('login', ['booking' => $booking]) }}" class="btn btn-info">Click here to login</a>
@elseif (!$event->isBookingOpenFor(auth()->user()))
    <button class="btn btn-danger disabled">Closed</button>
@elseif (!$event->multiple_bookings_allowed && auth()->user()->bookings->where('event_id', $event->id)->isNotEmpty())
    <i class="text-danger">You already have a booking</i>
@else
    <form action="{{ route('bookings.reservation.store', $booking) }}" method="post">
        @csrf
        <button type="submit" @class([
            'btn btn-success',
            'vwzz-button' => $event->name === 'Napoli Real Operations' && \Illuminate\Support\Str::contains((string) $booking->callsign, ['WMT', 'WZZ']),
        ])>BOOK NOW</button>
    </form>
@endif
