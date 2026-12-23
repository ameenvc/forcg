<div class="procedure-title-group">
    <span class="procedure-title-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'file'])</span>
    <div class="procedure-title-copy">
        <h2 class="block-title procedure-title-name">{{ $docname->document_name }}</h2>
        <div class="procedure-title-meta">
            <span>{{ $docname->type ?: 'Procedure' }}</span>
            @if($docname->document_number)
                <span aria-hidden="true">·</span>
                <span>{{ $docname->document_number }}</span>
            @endif
            @if(request()->routeIs('doc.procedures_draft'))
                <span aria-hidden="true">·</span>
                <span>{{ $docname->status ?: 'Draft' }}</span>
            @endif
        </div>
    </div>
</div>
