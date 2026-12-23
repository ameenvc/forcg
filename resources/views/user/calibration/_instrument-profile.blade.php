@php
    $status = trim((string) ($facts['Status'] ?? ''));
    $tone = [
        'calibrated' => 'success',
        'near to expiry' => 'warning',
        'expired' => 'red',
        'under calibration' => 'blue',
    ][strtolower($status)] ?? 'secondary';
    $summaryFields = ['Department', 'Type', 'Calibration frequency', 'Calibration date', 'Next calibration due'];
    $summary = array_intersect_key(array_replace(array_fill_keys($summaryFields, null), $facts), array_flip($summaryFields));
    $technical = array_diff_key($facts, $summary, ['Status' => true]);
    $photoUrl = $instrument->instrument_image_path ? route('calibration.instrument.photo', $instrument->id) : null;
@endphp
<section class="record-analysis-card instrument-profile">
    <div class="instrument-profile-overview">
        <div class="instrument-profile-heading">
            <h2>Instrument overview</h2>
            <span class="status status-{{ $tone }}">{{ $status ?: 'Not calibrated' }}</span>
        </div>
        <dl class="instrument-profile-facts">
            @foreach($summary as $label => $value)
                <div @if($label === 'Next calibration due') class="instrument-profile-due" @endif>
                    <dt>{{ $label === 'Type' ? 'Calibration method' : $label }}</dt>
                    <dd>
                        @if(in_array($label, ['Calibration date', 'Next calibration due'], true) && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) && strtotime($value) !== false)
                            <time datetime="{{ $value }}">{{ \App\Helpers\Calibration\CalibrationDate::display($value) }}</time>
                        @else
                            {{ filled($value) ? ($label === 'Type' ? ucfirst($value) : $value) : '—' }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>
    @if($photoUrl)
        <figure class="instrument-profile-photo">
            <a href="{{ $photoUrl }}" target="_blank" rel="noopener" aria-label="Open full-size photo of {{ $instrument->Instrument_no }} in a new tab">
                <img src="{{ $photoUrl }}" alt="Instrument {{ $instrument->Instrument_no }}">
                <span><i class="fa fa-expand" aria-hidden="true"></i> View photo</span>
            </a>
        </figure>
    @endif
</section>

@if($technical)
    <section class="record-analysis-card instrument-profile-technical">
        <h2>Instrument details</h2>
        <dl class="instrument-profile-facts">
            @foreach($technical as $label => $value)
                <div @if(mb_strlen((string) $value) > 90) class="instrument-profile-wide" @endif>
                    <dt>{{ $label }}</dt>
                    <dd>{{ $label === 'First use date' ? \App\Helpers\Calibration\CalibrationDate::display($value) : (filled($value) ? $value : '—') }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
