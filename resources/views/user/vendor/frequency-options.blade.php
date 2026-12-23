@foreach(\App\Services\VendorWorkflow::evaluationFrequencies() as $frequency => $label)
    <option value="{{ $frequency }}" @if($selectedFrequency === $frequency) selected @endif>{{ $label }}</option>
@endforeach
