@foreach($sections as $heading => $fields)
    <section class="risk-form-section cgbod-form-section" id="{{ $sectionPrefix ?? 'context' }}-{{ \Illuminate\Support\Str::slug($heading) }}">
        <div class="rf-section-heading"><h2>{{ $heading }}</h2></div>
        <div class="context-form-fields">
            @foreach($fields as $key => $field)
                @include('user.context.form-field')
            @endforeach
        </div>
    </section>
@endforeach
