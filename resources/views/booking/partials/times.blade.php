@if ($booking->event->uses_times && ($flight->ctot || $flight->eta))
    <div class="row mb-2">
        @if ($flight->ctot)
            <div class="col-md-6">
                <x-forms.form-group :label="__('STD')">
                    <strong>{{ $flight->formatted_ctot }}</strong>
                </x-forms.form-group>
            </div>
        @endif
        @if ($flight->eta)
            <div class="col-md-6">
                <x-forms.form-group :label="__('STA')">
                    <strong>{{ $flight->formatted_eta }}</strong>
                </x-forms.form-group>
            </div>
        @endif
    </div>
@endif
