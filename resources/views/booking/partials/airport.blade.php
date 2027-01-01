<x-forms.form-group :label="$label">
    <strong>{{ $airport->icao }}</strong>
    <small class="text-muted d-block">{{ $airport->name }} ({{ $airport->iata }})</small>
</x-forms.form-group>
