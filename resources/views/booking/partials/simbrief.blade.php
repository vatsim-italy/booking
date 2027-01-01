@php
    preg_match('/^([A-Z]{2,3})(\d+).*$/', $booking->formatted_callsign, $callsignParts);

    $simbriefUrl = 'https://dispatch.simbrief.com/options/custom?' . http_build_query([
        'type' => $booking->acType,
        'route' => $flight->route,
        'airline' => $callsignParts[1] ?? '',
        'fltnum' => $callsignParts[2] ?? '',
        'orig' => $flight->airportDep?->icao,
        'dest' => $flight->airportArr?->icao,
        'callsign' => $booking->formatted_callsign,
        'date' => $flight->ctot?->format('dMy'),
        'deph' => $flight->ctot?->format('H'),
        'depm' => $flight->ctot?->format('i'),
    ]);
@endphp

<x-forms.form-group :label="__('Flight Planning')">
    <a href="{{ $simbriefUrl }}" target="_blank" rel="noreferrer noopener"
        class="btn btn-outline-primary btn-sm d-inline-flex align-items-center">
        <i class="fas fa-file-export me-2" aria-hidden="true"></i>{{ __('Open in SimBrief') }}
    </a>
    <small class="text-muted d-block mt-1">{{ __('Pre-filled with your flight details') }}</small>
</x-forms.form-group>
