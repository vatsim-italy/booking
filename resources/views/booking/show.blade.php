@extends('layouts.app')

@section('content')
    <x-forms.alert />
    @include('layouts.alert')

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">
                        {{ $booking->event->name }} |
                        {{ $booking->status === \App\Enums\BookingStatus::BOOKED ? __('My Booking') : __('My Reservation') }}
                    </h5>
                    <x-booking-status-badge class="ms-2" :booking="$booking" :pilot-id="auth()->id()" />
                </div>

                <div class="card-body">
                    <!-- Flight Information -->
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <x-forms.form-group :label="__('Callsign')">
                                <strong class="text-primary">{{ $booking->formatted_callsign }}</strong>
                            </x-forms.form-group>
                        </div>
                        <div class="col-md-6">
                            <x-forms.form-group :label="__('Aircraft code')">
                                <strong>{{ $booking->acType ?: 'N/A' }}</strong>
                            </x-forms.form-group>
                        </div>
                    </div>

                    @include('booking.partials.times')

                    <!-- Airport Information -->
                    <div class="row mb-2">
                        @foreach ([[__('ADEP'), $flight->airportDep], [__('ADES'), $flight->airportArr]] as [$label, $airport])
                            @if ($airport->exists)
                                <div class="col-md-6">
                                    @include('booking.partials.airport')
                                </div>
                            @endif
                        @endforeach
                    </div>

                    @include('booking.partials.route')

                    <x-turnaround :booking="$booking" :full-rotation="$fullRotation" />

                    @include('booking.partials.simbrief')

                    <!-- Oceanic Information -->
                    @if ($booking->event->is_oceanic_event)
                        <div class="row mb-2">
                            @include('booking.partials.oceanic')
                            <div class="col-md-4">
                                <x-forms.form-group :label="__('SELCAL')">
                                    <strong>{{ $booking->formatted_selcal }}</strong>
                                </x-forms.form-group>
                            </div>
                        </div>
                    @elseif ($flight->oceanicFL)
                        <x-forms.form-group :label="__('Cruise FL')">
                            <strong>{{ $flight->formatted_oceanicfl }}</strong>
                        </x-forms.form-group>
                    @endif

                    @include('booking.partials.resources')

                    @if ($flight->notes)
                        <x-forms.form-group :label="__('Notes')">
                            <strong>{{ $flight->formatted_notes }}</strong>
                        </x-forms.form-group>
                    @endif

                    <div class="d-flex flex-wrap gap-2 pt-3 mt-4 border-top">
                        @if ($booking->is_callsign_editable || $booking->allowsAircraftChoice())
                            <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-primary px-4">
                                <i class="fas fa-edit me-2"></i>{{ __('Edit Booking') }}
                            </a>
                        @endif

                        <x-confirm-button
                            confirm-text="Are you sure you want to cancel your booking?"
                            loading-message="Cancelling booking..."
                            form="cancel-booking"
                        >{{ __('Cancel Booking') }}</x-confirm-button>
                    </div>

                    <x-form :action="route('bookings.cancellation.destroy', $booking)" id="cancel-booking" method="DELETE" style="display: none;"></x-form>
                </div>
            </div>
        </div>
    </div>
@endsection
