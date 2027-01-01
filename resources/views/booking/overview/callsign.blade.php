<span class="text-nowrap">
    @switch($booking->status)
        @case(\App\Enums\BookingStatus::BOOKED)
            <span class="status-dot status-booked" title="Booked"></span>
            @break
        @case(\App\Enums\BookingStatus::RESERVED)
            <span class="status-dot status-reserved" title="Reserved"></span>
            @break
        @default
            <span class="status-dot status-available" title="Available"></span>
    @endswitch
    {{ $booking->formatted_callsign }}
    @if ($booking->is_request_slot)
        <span title="Custom slot"><i class="fas fa-star text-info ms-1 align-middle"></i></span>
    @endif
    @if ($booking->turnaroundCS)
        <span title="Turnaround available"><i class="fas fa-sync-alt text-info ms-1 align-middle"></i></span>
    @endif
</span>
