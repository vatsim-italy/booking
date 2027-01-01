<div class="row mb-2">
    <div class="col-md-6">
        <x-forms.form-group :label="__('PIC')">
            <strong>{{ $booking->user->pic }}</strong>
        </x-forms.form-group>
    </div>
    <div class="col-md-6">
        <x-forms.form-group :label="__('Route')">
            <strong>{{ $flight->route ?: '-' }}</strong>
        </x-forms.form-group>
    </div>
</div>
