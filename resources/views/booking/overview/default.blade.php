<thead>
    <tr>
        <th scope="col">From</th>
        <th scope="col">To</th>
        @if ($event->uses_times)
            <th scope="col"><abbr title="Scheduled Time of Departure">STD</abbr></th>
            <th scope="col"><abbr title="Scheduled Time of Arrival">STA</abbr></th>
        @endif
        <th scope="col">Callsign</th>
        <th scope="col">Aircraft</th>
        <th scope="col">Book | Available until {{ $event->endBooking->format('d-m-Y H:i') }}z</th>
    </tr>
</thead>
<tbody>
@foreach ($this->filteredBookings as $booking)
    @php
        $flight = $booking->flights->first();
    @endphp
        {{-- Check if flight belongs to the logged in user --}}
        <tr class="{{ auth()->check() && $booking->user_id === auth()->id() ? 'table-active' : '' }}" wire:key="{{ $booking->getKey() }}">
            <td>
                <x-airport-name :airport="$flight->airportDep" />
            </td>
            <td>
                <x-airport-name :airport="$flight->airportArr" />
            </td>
            @if ($booking->event->uses_times)
                <td>
                    {{ $flight->formatted_ctot }}
                </td>
                <td>
                    {{ $flight->formatted_eta }}
                </td>
            @endif
            <td class="{{ auth()->check() && auth()->user()->use_monospace_font ? 'font-monospace' : '' }}">
                @include('booking.overview.callsign')
            </td>
            <td class="{{ auth()->check() && auth()->user()->use_monospace_font ? 'font-monospace' : '' }}">
                {{ $booking->formatted_actype }}</td>
            <td>
                @include('booking.overview.action')
            </td>
        </tr>
@endforeach
</tbody>
