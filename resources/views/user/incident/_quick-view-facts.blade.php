<dl class="rq-facts">
    @foreach($facts as $label => $detail)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ filled($detail) ? $detail : '—' }}</dd>
        </div>
    @endforeach
</dl>
