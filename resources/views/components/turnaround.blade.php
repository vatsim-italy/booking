@props(['booking', 'fullRotation'])

@if ($fullRotation->count() > 1)
    <div class="card mb-4">
        <div class="card-header py-2 d-flex align-items-center">
            <i class="fas fa-sync-alt text-info me-2" aria-hidden="true"></i>
            <strong>{{ __('Turnaround Rotation') }}</strong>
            <span class="badge rounded-pill text-bg-light ms-auto">{{ $fullRotation->count() }} {{ __('flights') }}</span>
        </div>

        <ul class="list-group list-group-flush">
            @foreach ($fullRotation as $turnaround)
                @php
                    $leg = $turnaround->flights->first();
                @endphp
                <li class="list-group-item py-3 {{ $turnaround->is($booking) ? 'table-active' : '' }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <!-- Flight-strip style info line -->
                        <div class="d-flex flex-wrap align-items-center gap-2 text-nowrap">
                            <span class="badge text-bg-secondary" title="{{ __('Flight :n of rotation', ['n' => $loop->iteration]) }}">{{ $loop->iteration }}</span>

                            <span class="fw-bold"><i class="fas fa-plane me-1"></i>{{ $turnaround->callsign ?: '—' }}</span>
                            @if ($turnaround->is($booking))
                                <span class="text-muted small">({{ __('your flight') }})</span>
                            @endif

                            @if ($leg?->airportDep->exists && $leg->airportArr->exists)
                                <span class="text-muted">|</span>
                                <span>
                                    {{ $leg->airportDep->icao }}
                                    <i class="fas fa-long-arrow-alt-right mx-1"></i>
                                    {{ $leg->airportArr->icao }}
                                </span>
                            @endif

                            @if ($leg?->ctot || $leg?->eta)
                                <span class="text-muted">|</span>
                                <span class="text-muted small">
                                    {{ collect([$leg->ctot, $leg->eta])->filter()->map(fn ($time) => $time->format('H:i') . 'z')->implode(' · ') }}
                                </span>
                            @endif
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <x-booking-status-badge :booking="$turnaround" :pilot-id="$booking->user_id" />

                            @if ($turnaround->status === \App\Enums\BookingStatus::UNASSIGNED && $booking->event->multiple_bookings_allowed)
                                {{-- Its form is pushed below, as forms can't be nested --}}
                                <button type="submit" form="reserve-{{ $turnaround->uuid }}"
                                    class="btn btn-sm btn-outline-primary text-nowrap"
                                    title="{{ __('Reserve this turnaround slot') }}">
                                    <i class="fas fa-check-circle me-1" aria-hidden="true"></i>{{ __('Reserve slot') }}
                                </button>
                                @push('forms')
                                    <form action="{{ route('bookings.reservation.store', $turnaround) }}" method="post"
                                        id="reserve-{{ $turnaround->uuid }}" target="_blank" class="d-none">
                                        @csrf
                                    </form>
                                @endpush
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="card-body py-2 text-muted small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            {{ __('Turnarounds pair consecutive back-to-back flights for the same aircraft.') }}
        </div>
    </div>
@endif
