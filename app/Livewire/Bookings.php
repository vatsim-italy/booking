<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Flight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Computed;
use Livewire\Component;
use App\Enums\BookingStatus;

/**
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Booking[] $bookings
 */
class Bookings extends Component
{
    public Event $event;

    public int $refreshInSeconds = 0;

    public ?string $filter = null;

    public string $status = '';

    public string $dep = '';

    public string $arr = '';

    public bool $customOnly = false;

    public int $total = 0;

    public int $booked = 0;

    public function setFilter($filter): void
    {
        $this->filter = strtolower((string) $filter);

        unset($this->bookings);
    }

    public function resetFilters(): void
    {
        $this->reset('filter', 'status', 'dep', 'arr', 'customOnly');

        unset($this->bookings);
    }

    public function mount(): void
    {
        // Only enable polling if event is 'active'
        if (now()->between($this->event->bookingOpensAt(auth()->user()), $this->event->endEvent)) {
            $this->refreshInSeconds = 15;
        }
    }

    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        abort_unless(auth()->user()?->isAdmin || $this->event->is_online, 404);

        $this->booked = $this->bookings->where('status', BookingStatus::BOOKED)->count();

        $this->total = $this->bookings->count();

        // https://github.com/TomasVotruba/bladestan/issues/65#issuecomment-1582383622
        return view('livewire.bookings', [
            'event' => $this->event,
            'refreshInSeconds' => $this->refreshInSeconds,
            'filter' => $this->filter,
            'total' => $this->total,
            'booked' => $this->booked,
        ]);
    }

    /**
     * The rows to show. The totals count every booking, so they don't change with these filters.
     *
     * @return \Illuminate\Support\Collection<int, Booking>
     */
    #[Computed]
    public function filteredBookings(): \Illuminate\Support\Collection
    {
        $dep = strtoupper(trim($this->dep));
        $arr = strtoupper(trim($this->arr));

        return $this->bookings
            ->when($this->status !== '', fn ($bookings) => $bookings->where('status', BookingStatus::tryFrom((int) $this->status)))
            ->when($this->customOnly, fn ($bookings) => $bookings->where('is_request_slot', true))
            ->when($dep !== '', fn ($bookings) => $bookings->filter(
                fn (Booking $booking): bool => $booking->flights->contains(fn (Flight $flight): bool => str_starts_with((string) $flight->airportDep->icao, $dep))
            ))
            ->when($arr !== '', fn ($bookings) => $bookings->filter(
                fn (Booking $booking): bool => $booking->flights->contains(fn (Flight $flight): bool => str_starts_with((string) $flight->airportArr->icao, $arr))
            ));
    }

    /**
     * When the flight is at the event airport: arrivals at their ETA, everything else at its CTOT.
     */
    private function timeAtEvent(Flight $flight): ?int
    {
        // Events have string airport ids, flights have integers
        $isArrival = (int) $flight->arr === (int) $this->event->arr
            && (int) $flight->dep !== (int) $this->event->dep;

        return $isArrival
            ? ($flight->eta ?? $flight->ctot)?->timestamp
            : ($flight->ctot ?? $flight->eta)?->timestamp;
    }

    #[Computed]
    public function bookings()
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Booking> $bookings */
        $bookings = $this->event->bookings()
            ->with([
                'event',
                'user',
                'flights.airportDep',
                'flights.airportArr',
            ])
            ->withWhereHas('flights', function (Builder|HasMany $query): void {
                match ($this->filter) {
                    'departures' => $query->where('dep', $this->event->dep)->orderBy('ctot'),
                    'arrivals' => $query->where('arr', $this->event->arr)->orderBy('eta'),
                    default => $query->orderBy('eta')->orderBy('ctot'),
                };
            })
            ->get();

        return $bookings->sortBy(function (\App\Models\Booking $booking) {
            switch ($this->filter) {
                case 'departures':
                    return $booking->flights->first()?->ctot?->timestamp;
                case 'arrivals':
                    return $booking->flights->first()?->eta?->timestamp;
                default:
                    return $booking->flights->map(fn (Flight $flight): ?int => $this->timeAtEvent($flight))->filter()->min();
            }
        });
    }
}
