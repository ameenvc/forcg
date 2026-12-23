@php
    $rootCauses = $actions->pluck('cause')->filter(static function ($cause) {
        return $cause !== '';
    })->unique();
    $correctiveActions = $actions->filter(static function ($action) {
        return $action['action'] !== '';
    });
@endphp
@if($rootCauses->isNotEmpty())
    <section class="rq-section">
        <h3>Root cause</h3>
        @foreach($rootCauses as $cause)
            <p class="rq-prose">{{ $cause }}</p>
        @endforeach
    </section>
@endif
@if($correction)
    <section class="rq-section">
        <h3>Correction</h3>
        <p class="rq-prose">{{ $correction }}</p>
    </section>
@endif
@if($correctiveActions->isNotEmpty())
    <section class="rq-section">
        <h3>Corrective actions</h3>
        @foreach($correctiveActions as $action)
            <div class="rq-action-row">
                <a href="{{ $detailUrl }}#record-correction">{{ $action['action'] }}</a>
                @if(!empty($action['due']))<small>Due {{ $action['due'] }}</small>@endif
            </div>
        @endforeach
    </section>
@endif
@if($files->isNotEmpty())
    <section class="rq-section">
        <h3>Attachments <span class="rq-count">{{ $files->count() }}</span></h3>
        <div class="rq-tags">
            @foreach($files as $file)
                <a href="{{ asset($attachmentDirectory . rawurlencode($file)) }}" download="{{ $file }}">
                    <i class="fa fa-download" aria-hidden="true"></i> {{ $file }}
                </a>
            @endforeach
        </div>
    </section>
@endif
<section class="rq-section">
    <h3>Record history</h3>
    <div class="rq-audit">
        @foreach($history as [$event, $actor, $date])
            <div><span>{{ $event }}</span><strong>{{ $actor ?: 'Not recorded' }}</strong>
                @if($date && ($timestamp = strtotime($date)) !== false)<time>{{ date('d M Y', $timestamp) }}</time>@endif
            </div>
        @endforeach
    </div>
</section>
