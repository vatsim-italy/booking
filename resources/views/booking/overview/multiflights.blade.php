<thead>
    <tr>
        <th scope="col">Flight #1</th>
        <th scope="col">Flight #2</th>
        <th scope="col">Callsign</th>
        <th scope="col">Aircraft</th>
        <th scope="col">Book | Available until {{ $event->endBooking->format('d-m-Y H:i') }}z</th>
    </tr>
</thead>
<tbody>
@foreach ($this->filteredBookings as $booking)
    {{-- Check if flight belongs to the logged in user --}}
    <tr class="{{ auth()->check() && $booking->user_id === auth()->id() ? 'table-active' : '' }}"  wire:key="{{ $booking->getKey() }}">
        <td>
            <x-airport-ctot :booking="$booking" :order-by="1" />
        </td>
        <td>
            <x-airport-ctot :booking="$booking" :order-by="2" />
        </td>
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
