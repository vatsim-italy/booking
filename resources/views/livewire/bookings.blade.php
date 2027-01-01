<div {{ $refreshInSeconds ? "wire:poll.{$refreshInSeconds}s" : '' }}>
    <div class="page-header">
        <i class="fas fa-plane-departure page-header-icon"></i>
        <h3>{{ $event->name }} | {{ $filter ? ucfirst($filter) : 'Slot Table' }}</h3>
    </div>
    <p>
        @if ($event->hasOrderButtons())
            <button wire:click="setFilter(null)"
                    class="btn {{ !$filter ? 'btn-success' : 'btn-primary' }}">Show
                All
            </button>&nbsp;
            <button wire:click="setFilter('departures')"
                    class="btn {{ $filter === 'departures' ? 'btn-success' : 'btn-primary' }}">Show
                Departures
            </button>&nbsp;
            <button wire:click="setFilter('arrivals')"
                    class="btn {{ $filter === 'arrivals' ? 'btn-success' : 'btn-primary' }}">Show
                Arrivals
            </button>&nbsp;
        @endif
        @can('admin')
            <a href="{{ route('admin.events.bookings.index', $event) }}" class="btn btn-primary"><i class="fa fa-edit"></i>
                {{ __('Manage bookings') }}</a>&nbsp;
        @endcan
    </p>
    @include('layouts.alert')
    @if ($event->bookingOpensAt(auth()->user()) <= now() || auth()->user()?->isAdmin)
        <div class="filter-toolbar d-flex flex-wrap align-items-end gap-3">
            <div>
                <label class="filter-label" for="statusFilter">{{ __('Status') }}</label>
                <select wire:model.live="status" class="form-select form-select-sm w-auto" id="statusFilter">
                    <option value="">All statuses</option>
                    <option value="{{ \App\Enums\BookingStatus::UNASSIGNED }}">Available</option>
                    <option value="{{ \App\Enums\BookingStatus::RESERVED }}">Reserved</option>
                    <option value="{{ \App\Enums\BookingStatus::BOOKED }}">Booked</option>
                </select>
            </div>
            <div>
                <label class="filter-label" for="depFilter">{{ __('Departure') }}</label>
                <input wire:model.live.debounce.300ms="dep" type="text" id="depFilter" maxlength="4"
                    class="form-control form-control-sm w-auto text-uppercase" placeholder="ICAO" autocomplete="off">
            </div>
            <div>
                <label class="filter-label" for="arrFilter">{{ __('Arrival') }}</label>
                <input wire:model.live.debounce.300ms="arr" type="text" id="arrFilter" maxlength="4"
                    class="form-control form-control-sm w-auto text-uppercase" placeholder="ICAO" autocomplete="off">
            </div>
            <div class="form-check">
                <input wire:model.live="customOnly" class="form-check-input" type="checkbox" id="customOnly">
                <label class="form-check-label" for="customOnly">Custom only</label>
            </div>
            <button wire:click="resetFilters" type="button" class="btn btn-secondary btn-sm">
                <i class="fas fa-undo me-1"></i>Reset
            </button>
        </div>

        <span class="slots-counter">
            {{ __('Flights available') }}&nbsp;<strong>{{ (string) ($total - $booked) }}</strong>&nbsp;/&nbsp;{{ $total }}
        </span>
        <div class="table-responsive">
            <table class="table table-hover table-ui">
                @if ($event->event_type_id == \App\Enums\EventType::MULTIFLIGHTS->value)
                    @include('booking.overview.multiflights')
                @else
                    @include('booking.overview.default')
                @endif
            </table>
        </div>
    @else
        <h3>Bookings will be available at
            <strong>{{ $event->bookingOpensAt(auth()->user())->format('d-m-Y H:i') }}z</strong></h3>
    @endif
</div>
