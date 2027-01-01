@props(['booking', 'pilotId'])

@php
    use App\Enums\BookingStatus;

    $isPilot = $booking->user_id === $pilotId;
@endphp

@if ($booking->status === BookingStatus::UNASSIGNED)
    <span {{ $attributes->class('badge text-bg-success text-nowrap') }}>{{ __('Free') }}</span>
@elseif (! $isPilot)
    <span {{ $attributes->class('badge text-bg-warning text-nowrap') }}>{{ __('Booked by someone else') }}</span>
@else
    <span {{ $attributes->class('badge text-bg-success text-nowrap') }}>
        {{ $booking->status === BookingStatus::BOOKED ? __('Confirmed') : __('Reserved') }}
    </span>
@endif
