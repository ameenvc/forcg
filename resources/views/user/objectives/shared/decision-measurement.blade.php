@php
    $measurement = app(\App\Services\ObjectiveMeasurement::class);
    $method = $directionRecord->target_nature;
    $config = $measurement->config($directionRecord);
    $methodLabel = $measurement::METHODS[$method] ?? (filled($method) ? ucfirst($method) : 'Not recorded');
    $details = [
        'range' => ['Lower acceptable limit' => $config['lower'] ?? null, 'Upper acceptable limit' => $config['upper'] ?? null],
        'milestone' => ['Completion criteria' => $config['completion_criteria'] ?? null],
        'yes_no' => ['Desired answer' => isset($config['desired']) ? ((string) $config['desired'] === '1' ? 'Yes' : 'No') : null],
    ][$method] ?? [];
@endphp
<div class="form-group col-sm-6">
    <label class="col-sm-12 col-form-label" for="objective-saved-method">Measurement method</label>
    <div class="col-sm-12">
        <input class="form-control" id="objective-saved-method" type="text" value="{{ $methodLabel }}" readonly>
    </div>
</div>
@foreach($details as $label => $value)
    <div class="form-group col-sm-6">
        <label class="col-sm-12 col-form-label" for="objective-measurement-detail-{{ $loop->index }}">{{ $label }}</label>
        <div class="col-sm-12">
            @if($method === 'milestone')
                <textarea class="form-control" id="objective-measurement-detail-{{ $loop->index }}" rows="3" readonly>{{ $value ?? 'Not recorded' }}</textarea>
            @else
                <input class="form-control" id="objective-measurement-detail-{{ $loop->index }}" type="text" value="{{ $value ?? 'Not recorded' }}" readonly>
            @endif
        </div>
    </div>
@endforeach
