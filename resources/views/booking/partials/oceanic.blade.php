<div class="col-md-4">
    <x-forms.form-group :label="__('Track')">
        <strong>{{ $flight->oceanicTrack ?: 'T.B.D.' }}</strong>
    </x-forms.form-group>
</div>
<div class="col-md-4">
    <x-forms.form-group :label="__('Oceanic Entry FL')">
        <strong>{{ $flight->formatted_oceanicfl }}</strong>
    </x-forms.form-group>
</div>
