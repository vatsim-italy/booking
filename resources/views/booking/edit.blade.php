@extends('layouts.app')

@php
    use App\Enums\BookingStatus;

    $isReserved = $booking->status === BookingStatus::RESERVED;
    // On a request slot, the pilot fills in everything that staff left open
    $fillsInRequestSlot = $booking->awaitsPilotDetails();
    $openAirportFields = $fillsInRequestSlot ? $flight->openAirportFields() : [];
    $aircraftTypes = $booking->aircraftTypeGroup?->types ?? collect();
@endphp

@section('content')
    <x-forms.alert />
    @include('layouts.alert')

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        {{ $booking->event->name }} | {{ $isReserved ? __('My Reservation') : __('My Booking') }}
                    </h5>
                </div>

                <div class="card-body">
                    <x-form :action="route('bookings.update', $booking)" method="PATCH">
                        <!-- Flight Information -->
                        <div class="row mb-2">
                            <div class="col-md-6">
                                @if ($booking->is_callsign_editable || $fillsInRequestSlot)
                                    <x-forms.input name="callsign" :label="__('Callsign')" required maxlength="7"
                                        :value="old('callsign', $booking->callsign)"
                                        :help="__('Be sure to use valid ICAO codes. Ex: <strong>KLM</strong>1337, not KL1337')" />
                                @else
                                    <x-forms.form-group :label="__('Callsign')">
                                        <strong class="text-primary">{{ $booking->formatted_callsign }}</strong>
                                    </x-forms.form-group>
                                @endif
                            </div>
                            <div class="col-md-6">
                                @if ($aircraftTypes->isNotEmpty())
                                    <x-forms.select name="acType" :label="__('Aircraft code')" required
                                        :value="$booking->acType" :options="$aircraftTypes->pluck('type', 'type')" />
                                @elseif ($booking->is_actype_editable || $fillsInRequestSlot)
                                    <x-forms.input name="acType" :label="__('Aircraft code')" required minlength="3" maxlength="4"
                                        :value="old('acType', $booking->acType)"
                                        :help="__('Be sure to use valid ICAO codes. Ex: B738, not 737')" />
                                @else
                                    <x-forms.form-group :label="__('Aircraft code')">
                                        <strong>{{ $booking->formatted_actype }}</strong>
                                    </x-forms.form-group>
                                @endif
                            </div>
                        </div>

                        @include('booking.partials.times')

                        <!-- Airport Information -->
                        <div class="row mb-2">
                            @foreach (['dep' => [__('ADEP'), $flight->airportDep], 'arr' => [__('ADES'), $flight->airportArr]] as $field => [$label, $airport])
                                <div class="col-md-6">
                                    @if (in_array($field, $openAirportFields))
                                        <x-forms.airport-select :name="$field" :label="$label"
                                            :placeholder="__('Search by name or code...')" :search-url="route('airports.search')" />
                                    @elseif ($airport->exists)
                                        @include('booking.partials.airport')
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @include('booking.partials.route')

                        <x-turnaround :booking="$booking" :full-rotation="$fullRotation" />

                        <!-- Oceanic Information -->
                        @if ($booking->event->is_oceanic_event)
                            <div class="row mb-2">
                                @include('booking.partials.oceanic')
                                <div class="col-md-4">
                                    <x-forms.selcal :label="__('SELCAL')"
                                        :value1="old('selcal1', substr((string) $booking->selcal, 0, 2))"
                                        :value2="old('selcal2', substr((string) $booking->selcal, 3, 2))"
                                        :help="__('Two pairs of unique characters (A-Z and 1-9, no I/N/O) in order per pair: letters first, then digits.')" />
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

                        @if ($isReserved)
                            <div class="mb-4 p-3 border rounded">
                                <h6 class="mb-3">{{ __('Confirmation Requirements') }}</h6>
                                <input type="hidden" name="checkStudy" value="0">
                                <x-forms.checkbox name="checkStudy" required :label="__('I agree to study the provided briefing material')" value="1" />

                                <input type="hidden" name="checkCharts" value="0">
                                <x-forms.checkbox name="checkCharts" required :label="__('I agree to have the applicable charts at hand during the event')" value="1" />
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                            <x-forms.button type="submit" class="px-4">
                                <i class="fas fa-check me-2"></i>{{ $isReserved ? __('Confirm Booking') : __('Update Booking') }}
                            </x-forms.button>

                            @if ($isReserved)
                                <button type="submit" class="btn btn-danger px-4" form="cancel-form">
                                    <i class="fas fa-times me-2"></i>{{ __('Cancel Reservation') }}
                                </button>
                            @endif
                        </div>
                    </x-form>

                    <x-form :action="route('bookings.cancellation.destroy', $booking)" id="cancel-form" method="DELETE" style="display: none;"></x-form>
                </div>
            </div>
        </div>
    </div>
@endsection
