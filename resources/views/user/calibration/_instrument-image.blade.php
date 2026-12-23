@if($value->instrument_image_path)
    <section class="rq-section">
        <h3>Instrument image</h3>
        <img class="rq-instrument-image" src="{{ route('calibration.instrument.photo', $value->id) }}"
             alt="Instrument {{ $value->Instrument_no }}" loading="lazy">
    </section>
@endif
