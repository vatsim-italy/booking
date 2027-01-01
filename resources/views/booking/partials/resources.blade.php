@php
    $resources = collect([
        ['fa-plane-departure', __('Departure') . ' (' . $flight->airportDep?->icao . ')', $flight->airportDep?->links],
        ['fa-calendar-alt', __('Event Resources'), $booking->event->links],
        ['fa-plane-arrival', __('Arrival') . ' (' . $flight->airportArr?->icao . ')', $flight->airportArr?->links],
    ])->filter(fn (array $resource): bool => (bool) $resource[2]?->isNotEmpty());
@endphp

<div class="mb-4">
    <div class="section-header">
        <i class="fas fa-link text-primary me-2" aria-hidden="true"></i>
        <h6>{{ __('Airport Resources') }}</h6>
    </div>

    @if ($resources->isEmpty())
        <p class="text-muted mb-0">N/A</p>
    @else
        <div class="row g-3">
            @foreach ($resources as [$icon, $title, $links])
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header py-2 d-flex align-items-center">
                            <i class="fas {{ $icon }} text-primary me-2" aria-hidden="true"></i>
                            <strong>{{ $title }}</strong>
                        </div>
                        <ul class="list-group list-group-flush">
                            @foreach ($links as $link)
                                <li class="list-group-item py-2">
                                    <a href="{{ $link->url }}" rel="noreferrer noopener" target="_blank"
                                        class="text-decoration-none d-flex align-items-center">
                                        <i class="fas fa-external-link-alt me-2 text-muted" aria-hidden="true"></i>
                                        <span>{{ $link->name ?: $link->type->name }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
